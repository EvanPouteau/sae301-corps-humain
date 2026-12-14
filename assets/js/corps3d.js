// assets/js/corps3d.js · Propriétaire : Serena · V2 (corps et calques), V3 et V4 (sélection) · module 3D écrit et testé dans Bureau\TEST
// COMMIT-DEBUT J1-SE1 · Module Corps3D (copié du prototype testé ; seul le chemin du décodeur Draco change)
// Corps3D : visionneuse 3D du corps de référence, réutilisable dans le site.
//
// Charge les modèles anatomiques (BodyParts3D + Z-Anatomy, un fichier .glb par calque) et
// regroupe leurs pièces en « structures » du catalogue (une structure = une fiche du site).
//
//   const corps = new Corps3D(document.querySelector('#corps'), { calquesVisibles: ['muscles'] });
//   await corps.pret;                                          // premier calque chargé
//   corps.addEventListener('selection', (e) => afficherFiche(e.detail));
//   corps.afficherCalque('squelette', true);                   // charge le fichier au premier affichage
//   corps.selectionner('biceps-brachial');
//   corps.allumer(['biceps-brachial', 'triceps-brachial']);    // cases du glossaire, étape d'un parcours
//
// Le conteneur prend toute la place qu'on lui donne. Les couleurs d'interface viennent
// des variables CSS de la charte (--accent, --texte-secondaire).

import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/addons/loaders/DRACOLoader.js';
import { CALQUES, STRUCTURES, EXCLUSIONS, MODELES } from './catalogue.js';

const DECODEUR_DRACO = new URL('../3d/lib/draco/', import.meta.url).href;
const GRIS = new THREE.Color('#9AA3B2');

// Côté d'une pièce d'après son nom : « Left humerus » (BodyParts3D) ou « Femur L » (HRA).
const cote = (nom) => {
  if (/\bleft\b/i.test(nom) || /\sL(\s[a-z0-9]+)?$/.test(nom)) return 'gauche';
  if (/\bright\b/i.test(nom) || /\sR(\s[a-z0-9]+)?$/.test(nom)) return 'droite';
  return null;
};

// Contour de la structure sélectionnée (charte : « contour épais et nom affiché »).
const matiereContour = () => new THREE.ShaderMaterial({
  uniforms: { couleur: { value: new THREE.Color('#2457C5') }, epaisseur: { value: 0.0016 } },
  vertexShader: `
    uniform float epaisseur;
    void main() {
      vec3 p = position + normalize(normal) * epaisseur;
      gl_Position = projectionMatrix * modelViewMatrix * vec4(p, 1.0);
    }`,
  fragmentShader: `
    uniform vec3 couleur;
    void main() {
      gl_FragColor = vec4(couleur, 1.0);
      #include <colorspace_fragment>
    }`,
  side: THREE.BackSide,
});

// Peau « fantôme » : seuls les bords de la silhouette restent visibles.
const matiereFantome = (couleur = '#4E5B70', opacite = 0.55) => new THREE.ShaderMaterial({
  uniforms: { couleur: { value: new THREE.Color(couleur) }, opacite: { value: opacite } },
  vertexShader: `
    varying vec3 vN; varying vec3 vV;
    void main() {
      vec4 mv = modelViewMatrix * vec4(position, 1.0);
      vN = normalize(normalMatrix * normal); vV = normalize(-mv.xyz);
      gl_Position = projectionMatrix * mv;
    }`,
  fragmentShader: `
    uniform vec3 couleur; uniform float opacite;
    varying vec3 vN; varying vec3 vV;
    void main() {
      float f = pow(1.0 - abs(dot(normalize(vN), normalize(vV))), 2.4);
      gl_FragColor = vec4(couleur, f * opacite);
      #include <colorspace_fragment>
    }`,
  transparent: true,
  depthWrite: false,
  userData: { fantome: true },
});

// Corps de référence : retire la zone génitale de la peau (BodyParts3D est un corps masculin).
// Coordonnées propres à ce modèle (mètres, pieds à y = 0, face vers +z). La peau n'étant
// affichée qu'en contour, le trou laissé ne se voit pas. Pour une peau opaque, il faudra
// corriger le modèle dans Blender.
function neutraliserPeau(maillage) {
  const geo = maillage.geometry;
  const pos = geo.attributes.position;
  // seule la partie en avant du pubis et des cuisses dépasse z = 7 cm à cette hauteur
  const saillant = (i) => {
    const x = pos.getX(i), y = pos.getY(i), z = pos.getZ(i);
    return Math.abs(x) < 0.046 && y > 0.755 && y < 0.88 && z > 0.07 + Math.max(0, y - 0.86) * 0.6;
  };
  const index = geo.index ? geo.index.array : Array.from({ length: pos.count }, (_, i) => i);
  const garde = [];
  for (let t = 0; t < index.length; t += 3) {
    const n = saillant(index[t]) + saillant(index[t + 1]) + saillant(index[t + 2]);
    if (n < 2) garde.push(index[t], index[t + 1], index[t + 2]);
  }
  geo.setIndex(garde);
  geo.computeBoundingBox();
  geo.computeBoundingSphere();
}

const ombreSol = () => {
  const c = document.createElement('canvas');
  c.width = c.height = 128;
  const g = c.getContext('2d');
  const d = g.createRadialGradient(64, 64, 0, 64, 64, 64);
  d.addColorStop(0, 'rgba(0,0,0,0.25)');
  d.addColorStop(1, 'rgba(0,0,0,0)');
  g.fillStyle = d;
  g.fillRect(0, 0, 128, 128);
  return new THREE.CanvasTexture(c);
};

export class Corps3D extends EventTarget {
  constructor(conteneur, options = {}) {
    super();
    this.conteneur = conteneur;
    this.calques = options.calques ?? CALQUES;
    this.catalogue = new Map((options.structures ?? STRUCTURES).map((s) => [s.id, s]));
    this.modeles = options.modeles ?? MODELES;
    this.modele = options.modele ?? 'homme';
    this.cheminModeles = options.cheminModeles ?? 'modeles/';
    this.exclusions = options.exclusions ?? EXCLUSIONS;
    this.visibles = new Set(options.calquesVisibles ?? ['muscles']);
    this.modePeau = options.peau ?? 'fantome'; // 'fantome' (contour) | 'masquee'
    this.reduireAnimations = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    this.selection = null; // id d'une structure, ou une pièce sans fiche (objet THREE.Mesh)
    this.allumes = new Set();
    this.survol = null;
    this.groupes = new Map(); // calque → THREE.Group chargé
    this.chargements = new Map(); // calque → Promise
    this.parStructure = new Map(); // id → [maillages]
    this.centre = new THREE.Vector3(0, 0.88, 0);
    this.hauteur = 1.76;
    this._aRendre = true;
    this._transition = null;
    this._contours = [];

    this._creerScene();
    this._brancherEvenements();
    this.majTheme();
    this.vueDe('face', false);
    this._boucle = this._boucle.bind(this);
    this._idBoucle = requestAnimationFrame(this._boucle);

    this.pret = this._chargerTout();
  }

  // La peau sert aussi à mesurer le corps (centre et hauteur pour cadrer la caméra).
  _chargerTout() {
    return Promise.all([this._chargerPeau(), ...[...this.visibles].map((c) => this._charger(c))])
      .then(() => { this._appliquerEtats(); this.vueDe('face', false); });
  }

  // ---------- API publique ----------

  /** Structures du catalogue : [{ id, nom, calque, categorie, description }] */
  structures() {
    return [...this.catalogue.values()];
  }

  /** Affiche ou masque un calque. Le fichier est chargé au premier affichage. */
  async afficherCalque(calque, visible = true) {
    if (visible) this.visibles.add(calque); else this.visibles.delete(calque);
    this._appliquerEtats();
    this.dispatchEvent(new CustomEvent('calques', { detail: [...this.visibles] }));
    if (visible) await this._charger(calque);
    if (!visible && this._calqueDeSelection() === calque) this.selectionner(null, { cadrer: false });
    this._appliquerEtats();
  }

  calquesVisibles() { return [...this.visibles]; }

  /** Change de corps ('homme' ou 'femme') en gardant les calques affichés et la structure sélectionnée. */
  async changerModele(modele) {
    if (modele === this.modele || !this.modeles[modele]) return;
    const garder = typeof this.selection === 'string' ? this.selection : null;
    this.modele = modele;
    this.selection = null;
    this.survol = null;
    for (const groupe of [...this.groupes.values(), this.peau].filter(Boolean)) {
      groupe.removeFromParent();
      groupe.traverse((o) => {
        if (!o.isMesh) return;
        o.geometry.dispose();
        const orig = o.userData.original;
        if (orig) {
          for (const v of Object.values(orig.userData.variantes ?? {})) v.dispose();
          orig.dispose();
        }
      });
    }
    this.groupes.clear();
    this.chargements.clear();
    this.parStructure.clear();
    this.peau = null;
    this._appliquerEtats();
    this.dispatchEvent(new CustomEvent('modele', { detail: modele }));
    this.pret = this._chargerTout();
    await this.pret;
    if (garder) await this.selectionner(garder, { cadrer: false });
    else this.dispatchEvent(new CustomEvent('selection', { detail: null }));
  }

  /** Sélectionne une structure par son id (null pour désélectionner). Affiche et charge son calque si besoin. */
  async selectionner(id, { cadrer = true } = {}) {
    if (id && typeof id === 'string') {
      const s = this.catalogue.get(id);
      if (!s) return;
      if (!this.visibles.has(s.calque)) await this.afficherCalque(s.calque, true);
      else await this._charger(s.calque);
      if (!this.parStructure.get(id)?.length) {
        console.warn(`[Corps3D] Aucune pièce 3D pour « ${id} »`);
        return;
      }
    }
    this.selection = id || null;
    if (this.selection && cadrer) this.cadrer(this.selection);
    this._appliquerEtats();
    this.dispatchEvent(new CustomEvent('selection', { detail: this._infos(this.selection) }));
  }

  /** Met en évidence plusieurs structures ; [] pour tout rallumer. */
  async allumer(ids = []) {
    this.allumes = new Set(ids.filter((id) => this.catalogue.has(id)));
    for (const id of this.allumes) {
      const calque = this.catalogue.get(id).calque;
      if (!this.visibles.has(calque)) this.visibles.add(calque);
    }
    this._appliquerEtats();
    await Promise.all([...this.visibles].map((c) => this._charger(c)));
    this._appliquerEtats();
  }

  /** Cadre une structure (id ou pièce), ou tout le corps avec null, en gardant l'angle de vue. */
  cadrer(cible = null, anime = true) {
    let centre = this.centre.clone();
    let rayon = this.hauteur / 2;
    const maillages = this._maillagesDe(cible);
    if (maillages.length) {
      // structure paire : on cadre un seul côté (le gauche du corps)
      const sphere = this._sphere(this._unCote(maillages));
      centre = sphere.center;
      rayon = Math.max(sphere.radius * 1.5, 0.1);
    }
    const dir = this.camera.position.clone().sub(this.controles.target).normalize();
    this._allerVers(centre, centre.clone().add(dir.multiplyScalar(this._distancePour(rayon))), anime);
  }

  /** Vue prédéfinie : 'face', 'dos', 'gauche' ou 'droite'. */
  vueDe(nom, anime = true) {
    const dirs = { face: [0, 0.05, 1], dos: [0, 0.05, -1], gauche: [1, 0.05, 0], droite: [-1, 0.05, 0] };
    const dir = new THREE.Vector3(...(dirs[nom] ?? dirs.face)).normalize();
    const centre = this.centre.clone();
    this._allerVers(centre, centre.clone().add(dir.multiplyScalar(this._distancePour(this.hauteur / 2))), anime);
  }

  /** Peau : 'fantome' (contour transparent) ou 'masquee'. */
  afficherPeau(mode = 'fantome') {
    this.modePeau = mode;
    this._appliquerEtats();
  }

  /** À appeler quand le thème clair/sombre change : relit les variables CSS de la charte. */
  majTheme() {
    const css = getComputedStyle(this.conteneur);
    const lire = (nom, defaut) => css.getPropertyValue(nom).trim() || defaut;
    this.couleurAccent = new THREE.Color(lire('--accent', '#2457C5'));
    this._matContour.uniforms.couleur.value.copy(this.couleurAccent);
    this._matFantome.uniforms.couleur.value.set(lire('--texte-secondaire', '#4E5B70'));
    this._matEstompe.uniforms.couleur.value.set(lire('--texte-secondaire', '#4E5B70'));
    this._demanderRendu();
  }

  detruire() {
    cancelAnimationFrame(this._idBoucle);
    this._observateur.disconnect();
    this.controles.dispose();
    this.scene.traverse((o) => {
      o.geometry?.dispose();
      for (const m of [].concat(o.material ?? [])) m.dispose();
    });
    this._draco.dispose();
    this.renderer.dispose();
    this.renderer.domElement.remove();
    for (const el of [this.etiquette, this.bulle, this.attente]) el.remove();
  }

  // ---------- Chargement des modèles ----------

  _charger(calque) {
    if (!this.calques[calque]) return Promise.resolve();
    if (!this.chargements.has(calque)) {
      const fichier = this._fichier(this.calques[calque].fichier);
      this._attente(+1, this.calques[calque].nom);
      const p = this._loader.loadAsync(fichier)
        .then((gltf) => { if (this.chargements.get(calque) === p) this._preparerCalque(calque, gltf.scene); })
        .catch((err) => {
          console.error(`[Corps3D] Impossible de charger ${fichier}`, err);
          this.dispatchEvent(new CustomEvent('erreur', { detail: { calque, fichier, err } }));
        })
        .finally(() => this._attente(-1));
      this.chargements.set(calque, p);
    }
    return this.chargements.get(calque);
  }

  _fichier(nom) {
    return `${this.cheminModeles}${this.modeles[this.modele].prefixe}${nom}.glb`;
  }

  // Règles de rattachement des pièces pour le modèle courant (la clé « femme » d'une structure
  // remplace motif et materiau pour ce modèle).
  _regles(calque) {
    return [...this.catalogue.values()]
      .filter((s) => s.calque === calque)
      .map((s) => {
        const r = { ...s, ...(s[this.modele] ?? {}) };
        return { id: s.id, re: r.motif ? new RegExp(r.motif, 'i') : null, materiau: r.materiau ?? null };
      });
  }

  _preparerCalque(calque, racine) {
    const aRetirer = [];
    const regles = this._regles(calque);
    racine.traverse((o) => {
      if (!o.isMesh) return;
      const nom = o.userData.nom ?? o.name;
      if (this.exclusions?.test(nom)) { aRetirer.push(o); return; }
      const mat = o.material;
      mat.userData.couleur ??= mat.color.clone();
      mat.userData.nomMateriau ??= mat.name;
      if (!o.geometry.attributes.normal) o.geometry.computeVertexNormals();
      // le nom l'emporte sur le matériau (ex. le cervelet de la femme a le matériau « cerveau »)
      const s = regles.find((r) => r.re?.test(nom)) ?? regles.find((r) => r.materiau && r.materiau === mat.name);
      o.userData = { ...o.userData, nom, calque, structure: s?.id ?? null, original: mat };
      if (s) {
        if (!this.parStructure.has(s.id)) this.parStructure.set(s.id, []);
        this.parStructure.get(s.id).push(o);
      }
    });
    for (const o of aRetirer) o.removeFromParent();
    racine.updateMatrixWorld(true);
    this.groupes.set(calque, racine);
    this.scene.add(racine);
    this._appliquerEtats();
  }

  _chargerPeau() {
    const modele = this.modele;
    return this._loader.loadAsync(this._fichier('peau')).then((gltf) => {
      if (modele !== this.modele) return; // l'utilisateur a changé de corps entre-temps
      const peau = gltf.scene;
      const aRetirer = [];
      peau.traverse((o) => {
        if (!o.isMesh) return;
        if (this.exclusions?.test(o.userData.nom ?? o.name)) { aRetirer.push(o); return; }
        o.userData.original = o.material;
        o.raycast = () => {}; // la peau n'est pas cliquable
      });
      for (const o of aRetirer) o.removeFromParent();
      if (this.exclusions && modele === 'homme') peau.traverse((o) => { if (o.isMesh && /^skin$/i.test(o.userData.nom ?? o.name)) neutraliserPeau(o); });
      const boite = new THREE.Box3().setFromObject(peau);
      this.hauteur = boite.max.y - boite.min.y;
      this.centre.copy(boite.getCenter(new THREE.Vector3()));
      this.centre.y -= this.hauteur * 0.035; // laisse la place à la barre des vues en bas
      this.peau = peau;
      this.scene.add(peau);
    }).catch((err) => console.warn('[Corps3D] Peau non chargée', err));
  }

  // ---------- Construction de la scène ----------

  _creerScene() {
    this.renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    this.renderer.outputColorSpace = THREE.SRGBColorSpace;
    const canvas = this.renderer.domElement;
    canvas.className = 'c3d-canvas';
    canvas.tabIndex = 0;
    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', 'Corps de référence en 3D. Flèches : tourner, + et − : zoomer, Échap : désélectionner. Les structures sont aussi accessibles par le glossaire.');
    this.conteneur.classList.add('c3d');
    this.conteneur.append(canvas);

    const div = (classe) => {
      const el = document.createElement('div');
      el.className = classe;
      el.hidden = true;
      this.conteneur.append(el);
      return el;
    };
    this.etiquette = div('c3d-etiquette');
    this.bulle = div('c3d-bulle');
    this.attente = div('c3d-chargement');
    this.attente.setAttribute('role', 'status');
    this._enAttente = 0;

    this.scene = new THREE.Scene();
    this.camera = new THREE.PerspectiveCamera(30, 1, 0.01, 30);
    this.scene.add(new THREE.HemisphereLight(0xffffff, 0x445066, 1.9));
    const cle = new THREE.DirectionalLight(0xffffff, 1.5);
    cle.position.set(1.5, 2.5, 3.5);
    const contre = new THREE.DirectionalLight(0xdfe8ff, 0.8);
    contre.position.set(-2, 1.5, -3);
    this.scene.add(cle, contre);

    const sol = new THREE.Mesh(
      new THREE.PlaneGeometry(0.9, 0.9).rotateX(-Math.PI / 2),
      new THREE.MeshBasicMaterial({ map: ombreSol(), transparent: true, depthWrite: false }),
    );
    sol.position.y = 0.001;
    sol.raycast = () => {};
    this.scene.add(sol);

    this._matContour = matiereContour();
    this._matFantome = matiereFantome(); // peau
    this._matEstompe = matiereFantome('#4E5B70', 0.3); // structures hors sélection
    // rayons X : contour seul, à la couleur du calque
    this._matRayonsX = Object.fromEntries(Object.entries(this.calques).map(([c, def]) => [c, matiereFantome(def.couleur, 0.5)]));

    this._draco = new DRACOLoader().setDecoderPath(DECODEUR_DRACO);
    this._loader = new GLTFLoader().setDRACOLoader(this._draco);

    this.controles = new OrbitControls(this.camera, canvas);
    this.controles.enableDamping = true;
    this.controles.dampingFactor = 0.12;
    this.controles.minDistance = 0.15;
    this.controles.maxDistance = 6;
    this.controles.target.copy(this.centre);
    this.controles.addEventListener('change', () => this._demanderRendu());
    this.controles.addEventListener('start', () => { this._transition = null; });

    this._observateur = new ResizeObserver(() => this._redimensionner());
    this._observateur.observe(this.conteneur);
    this._redimensionner();
  }

  _attente(delta, nom) {
    this._enAttente += delta;
    if (nom) this.attente.textContent = `Chargement : ${nom}…`;
    this.attente.hidden = this._enAttente <= 0;
  }

  // ---------- États visuels ----------

  _maillagesDe(cible) {
    if (!cible) return [];
    if (typeof cible === 'string') return this.parStructure.get(cible) ?? [];
    return [cible];
  }

  _calqueDeSelection() {
    if (!this.selection) return null;
    return typeof this.selection === 'string' ? this.catalogue.get(this.selection)?.calque : this.selection.userData.calque;
  }

  _infos(cible) {
    if (!cible) return null;
    if (typeof cible === 'string') {
      const { re, ...s } = this.catalogue.get(cible);
      return { ...s, pieces: this.parStructure.get(cible)?.length ?? 0 };
    }
    const u = cible.userData;
    return { id: null, nom: u.nom, calque: u.calque, fma: u.fma ?? null, origine: u.origine ?? null, sansFiche: true };
  }

  // Variante d'un matériau d'origine (mise en évidence), créée une seule fois.
  _variante(mat, nom, regler) {
    mat.userData.variantes ??= {};
    if (!mat.userData.variantes[nom]) {
      const v = mat.clone();
      regler(v, mat);
      mat.userData.variantes[nom] = v;
    }
    return mat.userData.variantes[nom];
  }

  _appliquerEtats() {
    const interieurs = ['squelette', 'organes', 'systeme_nerveux', 'vaisseaux'].filter((c) => this.visibles.has(c));
    const focus = new Set([
      ...this._maillagesDe(this.selection),
      ...(this.selection ? [] : [...this.allumes].flatMap((id) => this._maillagesDe(id))),
    ]);
    const survol = new Set(this._maillagesDe(this.survol));

    for (const [calque, groupe] of this.groupes) {
      groupe.visible = this.visibles.has(calque);
      // rayons X : une couche externe ne garde que ses contours si une couche intérieure est affichée
      const rayonsX = calque === 'muscles' && interieurs.length > 0;
      const squeletteTransparent = calque === 'squelette' && interieurs.some((c) => c !== 'squelette');

      groupe.traverse((o) => {
        if (!o.isMesh) return;
        const orig = o.userData.original;
        orig.color.copy(orig.userData.couleur);
        orig.opacity = squeletteTransparent ? 0.45 : 1;
        orig.transparent = squeletteTransparent;
        orig.depthWrite = !squeletteTransparent;
        if (focus.has(o) || survol.has(o)) {
          o.material = this._variante(orig, 'vif', (v, m) => {
            v.color.copy(m.userData.couleur);
            v.emissive = m.userData.couleur.clone().multiplyScalar(0.28);
            v.opacity = 1;
            v.transparent = false;
            v.depthWrite = true;
          });
          o.renderOrder = 2;
        } else if (focus.size) {
          o.material = this._matEstompe;
          o.renderOrder = 6;
        } else if (rayonsX) {
          o.material = this._matRayonsX[calque];
          o.renderOrder = 6;
        } else {
          o.material = orig;
          o.renderOrder = orig.transparent ? 5 : 0;
        }
      });
    }

    if (this.peau) {
      this.peau.visible = this.modePeau !== 'masquee';
      this._matFantome.uniforms.opacite.value = focus.size ? 0.2 : 0.55;
      this.peau.traverse((o) => {
        if (!o.isMesh) return;
        o.material = this._matFantome;
        o.renderOrder = 10;
      });
    }

    // contour de la sélection
    for (const c of this._contours) c.removeFromParent();
    this._contours = [];
    const calqueSel = this._calqueDeSelection();
    if (this.selection && this.visibles.has(calqueSel)) {
      for (const m of this._maillagesDe(this.selection)) {
        const c = new THREE.Mesh(m.geometry, this._matContour);
        c.matrixAutoUpdate = false;
        c.matrix.copy(m.matrixWorld);
        c.raycast = () => {};
        this.scene.add(c);
        this._contours.push(c);
      }
    }
    this._demanderRendu();
  }

  // Pour une structure paire, garde un seul côté (le gauche du corps) pour cadrer et étiqueter.
  _unCote(maillages) {
    const gauche = maillages.filter((m) => cote(m.userData.nom) === 'gauche');
    const droite = maillages.filter((m) => cote(m.userData.nom) === 'droite');
    return gauche.length && droite.length ? gauche : maillages;
  }

  _sphere(maillages) {
    const boite = new THREE.Box3();
    for (const m of maillages) {
      if (!m.geometry.boundingBox) m.geometry.computeBoundingBox();
      boite.union(m.geometry.boundingBox.clone().applyMatrix4(m.matrixWorld));
    }
    return boite.getBoundingSphere(new THREE.Sphere());
  }

  // ---------- Interaction ----------

  _brancherEvenements() {
    const canvas = this.renderer.domElement;
    this._raycaster = new THREE.Raycaster();
    this._pointeur = new THREE.Vector2();
    this._survolEnAttente = null;
    let depart = null;

    canvas.addEventListener('pointerdown', (e) => { depart = [e.clientX, e.clientY]; });
    canvas.addEventListener('pointerup', (e) => {
      if (!depart || Math.hypot(e.clientX - depart[0], e.clientY - depart[1]) > 6) return;
      const m = this._viser(e);
      if (!m) { this.selectionner(null, { cadrer: false }); return; }
      this.selectionner(m.userData.structure ?? m, { cadrer: true });
    });
    canvas.addEventListener('pointermove', (e) => {
      if (e.buttons || e.pointerType === 'touch') return;
      this._survolEnAttente = e; // traité une fois par image
    });
    canvas.addEventListener('pointerleave', () => {
      this._survolEnAttente = null;
      this.survol = null;
      this.bulle.hidden = true;
      this._appliquerEtats();
    });
    canvas.addEventListener('keydown', (e) => {
      const pas = Math.PI / 12;
      const actions = {
        ArrowLeft: () => this._tourner(-pas),
        ArrowRight: () => this._tourner(pas),
        ArrowUp: () => this._zoomer(0.85),
        ArrowDown: () => this._zoomer(1.18),
        '+': () => this._zoomer(0.85),
        '-': () => this._zoomer(1.18),
        Escape: () => this.selectionner(null, { cadrer: false }),
      };
      if (actions[e.key]) { e.preventDefault(); actions[e.key](); }
    });
  }

  // Renvoie le maillage visé (les pièces très transparentes sont traversées).
  _viser(e) {
    const r = this.renderer.domElement.getBoundingClientRect();
    this._pointeur.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
    this._raycaster.setFromCamera(this._pointeur, this.camera);
    const groupes = [...this.groupes.values()].filter((g) => g.visible);
    const touches = this._raycaster.intersectObjects(groupes, true);
    return touches.find((t) => !t.object.material.userData.fantome && t.object.material.opacity >= 0.3)?.object ?? null;
  }

  _traiterSurvol() {
    const e = this._survolEnAttente;
    this._survolEnAttente = null;
    const m = this._viser(e);
    const cible = m ? (m.userData.structure ?? m) : null;
    if (cible !== this.survol) {
      this.survol = cible;
      this.renderer.domElement.style.cursor = cible ? 'pointer' : 'grab';
      this._appliquerEtats();
      this.dispatchEvent(new CustomEvent('survol', { detail: this._infos(cible) }));
    }
    if (!cible || cible === this.selection) { this.bulle.hidden = true; return; }
    const r = this.conteneur.getBoundingClientRect();
    const infos = this._infos(cible);
    this.bulle.textContent = infos.sansFiche ? `${infos.nom} (pas de fiche)` : infos.nom;
    this.bulle.classList.toggle('c3d-bulle--sans-fiche', Boolean(infos.sansFiche));
    this.bulle.style.transform = `translate(${e.clientX - r.left + 14}px, ${e.clientY - r.top + 14}px)`;
    this.bulle.hidden = false;
  }

  _tourner(angle) {
    const offset = this.camera.position.clone().sub(this.controles.target);
    offset.applyAxisAngle(new THREE.Vector3(0, 1, 0), angle);
    this._allerVers(this.controles.target.clone(), this.controles.target.clone().add(offset), true, 250);
  }

  _zoomer(facteur) {
    const offset = this.camera.position.clone().sub(this.controles.target).multiplyScalar(facteur);
    offset.setLength(THREE.MathUtils.clamp(offset.length(), this.controles.minDistance, this.controles.maxDistance));
    this._allerVers(this.controles.target.clone(), this.controles.target.clone().add(offset), true, 250);
  }

  // ---------- Caméra ----------

  _distancePour(rayon) {
    const vfov = THREE.MathUtils.degToRad(this.camera.fov);
    const hfov = 2 * Math.atan(Math.tan(vfov / 2) * this.camera.aspect);
    return Math.max(rayon / Math.tan(vfov / 2), (rayon * 0.5) / Math.tan(hfov / 2)) * 1.1;
  }

  _allerVers(cible, position, anime = true, duree = 650) {
    if (!anime || this.reduireAnimations) {
      this._transition = null;
      this.controles.target.copy(cible);
      this.camera.position.copy(position);
      this.controles.update();
      this._demanderRendu();
      return;
    }
    this._transition = {
      debut: performance.now(), duree,
      deCible: this.controles.target.clone(), aCible: cible,
      dePos: this.camera.position.clone(), aPos: position,
    };
    this._demanderRendu();
  }

  _redimensionner() {
    const { clientWidth: l, clientHeight: h } = this.conteneur;
    if (!l || !h) return;
    this.renderer.setSize(l, h, false);
    this.camera.aspect = l / h;
    this.camera.updateProjectionMatrix();
    this._demanderRendu();
  }

  // ---------- Rendu à la demande (sobriété : rien n'est redessiné si rien ne bouge) ----------

  _demanderRendu() { this._aRendre = true; }

  _boucle(temps) {
    this._idBoucle = requestAnimationFrame(this._boucle);
    if (this._survolEnAttente) this._traiterSurvol();
    const t = this._transition;
    if (t) {
      const k = Math.min(1, (temps - t.debut) / t.duree);
      const e = k < 0.5 ? 4 * k * k * k : 1 - (-2 * k + 2) ** 3 / 2;
      this.controles.target.lerpVectors(t.deCible, t.aCible, e);
      this.camera.position.lerpVectors(t.dePos, t.aPos, e);
      if (k >= 1) this._transition = null;
      this._aRendre = true;
    }
    if (this.controles.update()) this._aRendre = true;
    if (!this._aRendre) return;
    this._aRendre = false;
    this.renderer.render(this.scene, this.camera);
    this._majEtiquette();
  }

  _majEtiquette() {
    const maillages = this._maillagesDe(this.selection);
    if (!maillages.length || !this.visibles.has(this._calqueDeSelection())) { this.etiquette.hidden = true; return; }
    const sphere = this._sphere(this._unCote(maillages));
    const p = sphere.center.clone().add(new THREE.Vector3(0, sphere.radius * 0.7, 0)).project(this.camera);
    if (p.z > 1) { this.etiquette.hidden = true; return; }
    const infos = this._infos(this.selection);
    const picto = this.calques[infos.calque]?.picto ?? '';
    this.etiquette.textContent = `${picto} ${infos.nom}`;
    const l = this.conteneur.clientWidth;
    const h = this.conteneur.clientHeight;
    this.etiquette.style.transform = `translate(-50%, -100%) translate(${(p.x * 0.5 + 0.5) * l}px, ${(-p.y * 0.5 + 0.5) * h - 8}px)`;
    this.etiquette.hidden = false;
  }
}
// COMMIT-FIN J1-SE1
