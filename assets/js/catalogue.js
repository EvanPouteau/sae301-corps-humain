// assets/js/catalogue.js · Propriétaire : Serena · V2 · id = structure.id_svg en base ; motif et materiau relient la fiche aux pièces 3D
// COMMIT-DEBUT J1-SE1 · Catalogue du corps 3D (copié du prototype : règles de rattachement des pièces)
// Catalogue du corps 3D : calques et structures.
//
// Les modèles 3D (dossier modeles/) contiennent environ 2 800 pièces anatomiques,
// nommées en anglais (BodyParts3D et Z-Anatomy). Une « structure » du site (une fiche,
// une ligne de la table structure) regroupe une ou plusieurs pièces :
//   motif    : expression régulière testée sur le nom anglais de la pièce (sans tenir compte des majuscules) ;
//   materiau : nom du matériau de la pièce dans le fichier .glb (utile pour le cerveau, le cœur…).
// Sur le site, ces données viendront de l'API (api/glossaire.php) : id = structure.id_svg,
// et motif pourra être une colonne de plus dans la table structure.
//
// Deux corps sont disponibles : « homme » (BodyParts3D / Z-Anatomy) et « femme » (Human Reference
// Atlas du NIH, complété par les pièces de l'homme déformées). Les pièces réelles de la femme ont
// d'autres noms : la clé « femme » d'une structure remplace alors motif et/ou materiau.

export const CALQUES = {
  squelette: { nom: 'Squelette', picto: '◇', couleur: '#8A6F4E', fichier: 'squelette' },
  muscles: { nom: 'Muscles', picto: '◒', couleur: '#C9524A', fichier: 'muscles' },
  organes: { nom: 'Organes', picto: '●', couleur: '#7B5EA7', fichier: 'organes' },
  systeme_nerveux: { nom: 'Système nerveux', picto: '✦', couleur: '#B07A0E', fichier: 'nerfs' },
  // Calque disponible dans les modèles mais absent de la charte : à valider par le groupe.
  vaisseaux: { nom: 'Vaisseaux', picto: '≈', couleur: '#3D63A8', fichier: 'vaisseaux', horsCharte: true },
};

export const MODELES = {
  femme: { nom: 'Femme', prefixe: 'insideout_femme_', credits: 'Modèles 3D : Human Reference Atlas (NIH, CC BY 4.0) ; BodyParts3D, © The Database Center for Life Science, CC BY-SA 2.1 JP ; Z-Anatomy, CC BY-SA 4.0. Modèles adaptés (assemblage en calques, déformation vers le corps féminin, optimisation web).' },
  homme: { nom: 'Homme', prefixe: 'insideout_', credits: 'Modèles 3D : BodyParts3D, © The Database Center for Life Science, CC BY-SA 2.1 JP ; Z-Anatomy, CC BY-SA 4.0. Modèles adaptés (regroupement en calques, optimisation web).' },
};

// Pièces retirées au chargement.
// 1. Structures propres à un sexe : le cahier des charges prévoit un « corps de référence » sans elles.
// 2. Graisse sous-cutanée du modèle femme (corpulent) : elle cacherait les organes.
export const EXCLUSIONS = new RegExp([
  'penis|scrot|testis|epididym|seminal vesicle|deferent duct|prostate|pubic hair|urethra|spermatic|cremaster|bulbospongios|ischiocavernos',
  'uterus|uterine|ovar|vagin|^cervix$|cervical os|cervicovaginal|fallopian|mammary|areol|nipple|lactiferous',
  '^fat( [LR])?$',
].join('|'), 'i');

const COTE = '(left |right )?';

export const STRUCTURES = [
  // Squelette
  { id: 'crane', nom: 'Crâne', calque: 'squelette', categorie: 'Tête', motif: `^(frontal bone|${COTE}parietal bone|occipital bone|${COTE}temporal bone|sphenoid bone|ethmoid|vomer|${COTE}(maxilla|zygomatic bone|nasal bone|lacrimal bone|palatine bone|inferior nasal concha))$`, description: "Boîte osseuse qui protège l'encéphale et porte le visage." },
  { id: 'mandibule', nom: 'Mandibule', calque: 'squelette', categorie: 'Tête', motif: '^mandible$', description: 'Seul os mobile du crâne : la mâchoire inférieure, qui permet de mastiquer et de parler.' },
  { id: 'colonne-vertebrale', nom: 'Colonne vertébrale', calque: 'squelette', categorie: 'Tronc', motif: 'vertebra|^atlas$|^axis$|^sacrum$|^coccyx$|intervertebral disk|nucleus pulposus', description: 'Empilement de 24 vertèbres et du sacrum, séparés par des disques : elle soutient le tronc et protège la moelle épinière.' },
  { id: 'cotes', nom: 'Côtes', calque: 'squelette', categorie: 'Tronc', motif: '(rib|costal cartilage)$', description: '12 paires d’os courbes qui forment la cage thoracique autour du cœur et des poumons.' },
  { id: 'sternum', nom: 'Sternum', calque: 'squelette', categorie: 'Tronc', motif: '^(body of sternum|manubrium|sternum)$', description: 'Os plat au centre de la poitrine, sur lequel s’attachent les côtes.' },
  { id: 'clavicule', nom: 'Clavicule', calque: 'squelette', categorie: 'Membre supérieur', motif: 'clavicle$', description: "Os en S qui relie le sternum à l'omoplate et maintient l'épaule écartée." },
  { id: 'omoplate', nom: 'Omoplate (scapula)', calque: 'squelette', categorie: 'Membre supérieur', motif: '^(left |right )scapula$', description: "Os plat du dos sur lequel s'articule le bras." },
  { id: 'humerus', nom: 'Humérus', calque: 'squelette', categorie: 'Membre supérieur', motif: 'humerus$', description: "Os du bras, entre l'épaule et le coude." },
  { id: 'radius', nom: 'Radius', calque: 'squelette', categorie: 'Membre supérieur', motif: '^(left |right )radius$', description: "Os de l'avant-bras du côté du pouce ; il tourne autour de l'ulna pour retourner la main." },
  { id: 'ulna', nom: 'Ulna (cubitus)', calque: 'squelette', categorie: 'Membre supérieur', motif: '^(left |right )ulna$', description: "Os de l'avant-bras du côté du petit doigt ; il forme la pointe du coude." },
  { id: 'main', nom: 'Os de la main', calque: 'squelette', categorie: 'Membre supérieur', motif: 'metacarpal bone|scaphoid|lunate|triquetral|pisiform|trapezium|trapezoid|capitate|hamate|phalanx of (thumb|index finger|middle finger|ring finger|little finger)', description: 'Carpe, métacarpes et phalanges : 27 os par main.' },
  { id: 'bassin', nom: 'Bassin (os coxaux)', calque: 'squelette', categorie: 'Tronc', motif: 'hip bone$|(ilium|ischium|pubis) compact bone', description: 'Ceinture osseuse qui relie la colonne aux membres inférieurs et porte le poids du tronc.' },
  { id: 'femur', nom: 'Fémur', calque: 'squelette', categorie: 'Membre inférieur', motif: 'femur( [LR])?$', description: 'Os de la cuisse, le plus long et le plus solide du corps.' },
  { id: 'rotule', nom: 'Rotule (patella)', calque: 'squelette', categorie: 'Membre inférieur', motif: '^(left |right )patella$|^patella [LR]$', description: 'Petit os devant le genou, dans le tendon du quadriceps.' },
  { id: 'tibia', nom: 'Tibia', calque: 'squelette', categorie: 'Membre inférieur', motif: '^(left |right )tibia$|^tibia [LR]$', description: 'Os principal de la jambe, qui porte le poids du corps.' },
  { id: 'fibula', nom: 'Fibula (péroné)', calque: 'squelette', categorie: 'Membre inférieur', motif: '^(left |right )fibula$|^fibula [LR]$', description: 'Os fin de la jambe, à côté du tibia ; il stabilise la cheville.' },
  { id: 'pied', nom: 'Os du pied', calque: 'squelette', categorie: 'Membre inférieur', motif: 'calcaneus|talus|navicular bone of foot|cuboid bone|cuneiform bone|metatarsal bone|phalanx of (big|second|third|fourth|little) toe|sesamoid bone of foot', description: 'Tarse, métatarses et phalanges : 26 os par pied.' },

  // Muscles
  { id: 'sterno-cleido-mastoidien', nom: 'Sterno-cléido-mastoïdien', calque: 'muscles', categorie: 'Cou', motif: 'sternocleidomastoid', description: 'Muscle du cou qui tourne et fléchit la tête.' },
  { id: 'trapeze', nom: 'Trapèze', calque: 'muscles', categorie: 'Dos', motif: 'trapezius', description: 'Grand muscle du haut du dos qui élève et rapproche les omoplates.' },
  { id: 'rhomboides', nom: 'Rhomboïdes', calque: 'muscles', categorie: 'Dos', motif: 'rhomboid', description: 'Muscles entre la colonne et les omoplates, qu’ils rapprochent.' },
  { id: 'deltoide', nom: 'Deltoïde', calque: 'muscles', categorie: 'Épaule et bras', motif: 'deltoid$', description: "Muscle qui arrondit l'épaule et lève le bras sur le côté." },
  { id: 'grand-pectoral', nom: 'Grand pectoral', calque: 'muscles', categorie: 'Tronc', motif: 'pectoralis major', description: 'Muscle de la poitrine qui rapproche le bras du corps et le pousse vers l’avant.' },
  { id: 'dentele-anterieur', nom: 'Dentelé antérieur', calque: 'muscles', categorie: 'Tronc', motif: 'serratus anterior', description: 'Muscle en dents de scie sur les côtes, qui plaque l’omoplate contre le thorax.' },
  { id: 'diaphragme', nom: 'Diaphragme', calque: 'muscles', categorie: 'Tronc', motif: '^diaphragm$', description: 'Muscle en coupole sous les poumons : c’est le principal muscle de la respiration.' },
  { id: 'obliques', nom: "Oblique externe de l'abdomen", calque: 'muscles', categorie: 'Tronc', motif: 'external oblique$', description: 'Muscle des flancs qui tourne et incline le tronc.' },
  { id: 'biceps-brachial', nom: 'Biceps brachial', calque: 'muscles', categorie: 'Épaule et bras', motif: 'biceps brachii', description: "Muscle à l'avant du bras qui fléchit le coude et tourne l'avant-bras." },
  { id: 'brachial', nom: 'Brachial', calque: 'muscles', categorie: 'Épaule et bras', motif: '^(left |right )brachialis$', description: 'Muscle sous le biceps, principal fléchisseur du coude.' },
  { id: 'triceps-brachial', nom: 'Triceps brachial', calque: 'muscles', categorie: 'Épaule et bras', motif: 'triceps brachii', description: "Muscle à l'arrière du bras qui tend le coude." },
  { id: 'muscles-avant-bras', nom: "Muscles de l'avant-bras", calque: 'muscles', categorie: 'Épaule et bras', motif: 'flexor carpi|extensor carpi|flexor digitorum (superficialis|profundus)|extensor digitorum$|brachioradialis|palmaris longus|pronator teres|supinator', description: 'Fléchisseurs et extenseurs qui bougent le poignet et les doigts.' },
  { id: 'grand-fessier', nom: 'Grand fessier', calque: 'muscles', categorie: 'Hanche et cuisse', motif: 'gluteus maximus', description: 'Muscle le plus volumineux du corps : il tend la hanche (monter, courir, se relever).' },
  { id: 'quadriceps', nom: 'Quadriceps', calque: 'muscles', categorie: 'Hanche et cuisse', motif: 'rectus femoris|vastus', description: "Quatre chefs à l'avant de la cuisse qui tendent le genou." },
  { id: 'sartorius', nom: 'Sartorius (couturier)', calque: 'muscles', categorie: 'Hanche et cuisse', motif: 'sartorius', description: 'Le muscle le plus long du corps, en diagonale sur la cuisse.' },
  { id: 'adducteurs', nom: 'Adducteurs', calque: 'muscles', categorie: 'Hanche et cuisse', motif: 'adductor (longus|brevis|magnus)|gracilis', description: 'Muscles de l’intérieur de la cuisse qui rapprochent les jambes.' },
  { id: 'ischio-jambiers', nom: 'Ischio-jambiers', calque: 'muscles', categorie: 'Hanche et cuisse', motif: 'biceps femoris|semitendinosus|semimembranosus', description: "Muscles à l'arrière de la cuisse qui fléchissent le genou et tendent la hanche." },
  { id: 'tibial-anterieur', nom: 'Tibial antérieur', calque: 'muscles', categorie: 'Jambe', motif: 'tibialis anterior', description: 'Muscle devant le tibia qui relève le pied.' },
  { id: 'gastrocnemien', nom: 'Gastrocnémien (mollet)', calque: 'muscles', categorie: 'Jambe', motif: 'gastrocnemius', description: 'Muscle du mollet qui pointe le pied et propulse la marche.' },
  { id: 'soleaire', nom: 'Soléaire', calque: 'muscles', categorie: 'Jambe', motif: 'soleus', description: 'Muscle profond du mollet, sous le gastrocnémien ; il forme avec lui le tendon d’Achille.' },

  // Organes
  { id: 'trachee', nom: 'Trachée et bronches', calque: 'organes', categorie: 'Respiration', motif: 'trachea|bronch|carina', femme: { motif: 'trachea|carina|bronchus|bronchi$', materiau: 'bronche' }, description: "Conduits qui amènent l'air jusqu'au fond des poumons." },
  { id: 'poumons', nom: 'Poumons', calque: 'organes', categorie: 'Respiration', motif: 'lobe of (left |right )lun', femme: { motif: 'bronchopulmonary seg|^hilum( (upper|middle|lower))?( [LR])?$', materiau: 'poumon' }, description: "Organes des échanges gazeux : ils font passer l'oxygène dans le sang." },
  { id: 'coeur', nom: 'Cœur', calque: 'organes', categorie: 'Circulation', materiau: 'coeur', description: 'Muscle creux qui propulse le sang dans tout le corps, environ 100 000 fois par jour.' },
  { id: 'foie', nom: 'Foie', calque: 'organes', categorie: 'Digestion', motif: 'hepatovenous segment|caudate lobe of liver', femme: { motif: null, materiau: 'foie' }, description: 'Plus grosse glande du corps : il filtre le sang, stocke l’énergie et produit la bile.' },
  { id: 'oesophage', nom: 'Œsophage', calque: 'organes', categorie: 'Digestion', motif: '^esophagus$', description: 'Tube musculaire qui fait descendre les aliments de la gorge à l’estomac.' },
  { id: 'estomac', nom: 'Estomac', calque: 'organes', categorie: 'Digestion', motif: '^stomach$', description: 'Poche qui brasse et commence à digérer les aliments.' },
  { id: 'intestin-grele', nom: 'Intestin grêle', calque: 'organes', categorie: 'Digestion', motif: 'duodenum|jejunum|ileum$', femme: { motif: 'duoden|jejenum|jejunum|^ileum' }, description: 'Long tube replié où les nutriments passent dans le sang.' },
  { id: 'gros-intestin', nom: 'Gros intestin (côlon)', calque: 'organes', categorie: 'Digestion', motif: 'colon$|^appendix$|^rectum$|ileocecal', femme: { motif: 'colon$|caecum|appendix|^rectum$|ileocecal' }, description: "Il encadre l'intestin grêle, réabsorbe l'eau et forme les selles." },
  { id: 'pancreas', nom: 'Pancréas', calque: 'organes', categorie: 'Digestion', motif: 'parenchyma of pancreas|^pancreas$', femme: { motif: 'pancreas' }, description: 'Glande qui produit des sucs digestifs et l’insuline.' },
  { id: 'rate', nom: 'Rate', calque: 'organes', categorie: 'Circulation', motif: '^spleen$', femme: { motif: null, materiau: 'rate' }, description: 'Organe qui filtre le sang et participe à l’immunité.' },
  { id: 'reins', nom: 'Reins', calque: 'organes', categorie: 'Élimination', motif: 'kidney$', femme: { motif: 'kidney|^renal (papilla|pyramid|column|pelvis)|calyx', materiau: 'rein' }, description: "Deux organes qui filtrent le sang et produisent l'urine." },
  { id: 'vessie', nom: 'Vessie', calque: 'organes', categorie: 'Élimination', motif: '^urinary bladder$', femme: { motif: 'urinary bladder|ureteral orifice' }, description: "Réservoir qui stocke l'urine." },

  // Système nerveux
  { id: 'encephale', nom: 'Cerveau', calque: 'systeme_nerveux', categorie: 'Système nerveux central', materiau: 'cerveau', motif: 'white matter of telencephalon|thalamu|^midbrain$|^pons$', description: 'Centre de commande : pensée, mouvements volontaires, sens et mémoire.' },
  { id: 'cervelet', nom: 'Cervelet', calque: 'systeme_nerveux', categorie: 'Système nerveux central', materiau: 'cervelet', femme: { materiau: null, motif: 'cerebell|vermis' }, description: "Il coordonne les mouvements et l'équilibre." },
  { id: 'moelle-epiniere', nom: 'Moelle épinière', calque: 'systeme_nerveux', categorie: 'Système nerveux central', motif: 'spinal cor|spinal trac|spino\\w* trac|medulla oblongata|cauda equin', description: 'Cordon nerveux dans la colonne qui relie le cerveau au reste du corps.' },
  { id: 'nerfs-intercostaux', nom: 'Nerfs intercostaux', calque: 'systeme_nerveux', categorie: 'Nerfs du tronc', motif: '^intercostal nerves$', description: 'Nerfs qui longent les côtes et commandent les muscles de la respiration.' },
  { id: 'nerfs-membre-superieur', nom: 'Nerfs du bras', calque: 'systeme_nerveux', categorie: 'Nerfs des membres', motif: 'median nerve|radial nerve|ulnar nerve|brachial plexus|musculocutaneous|\\baxillary nerve|brachial cutaneous|antebrachial cutaneous', description: 'Plexus brachial et nerfs médian, radial et ulnaire, jusqu’aux doigts.' },
  { id: 'nerf-femoral', nom: 'Nerf fémoral', calque: 'systeme_nerveux', categorie: 'Nerfs des membres', motif: 'femoral nerve|saphenous', description: "Nerf de l'avant de la cuisse qui commande le quadriceps." },
  { id: 'nerf-sciatique', nom: 'Nerf sciatique', calque: 'systeme_nerveux', categorie: 'Nerfs des membres', motif: 'sciatic|tibial nerve|fibular nerve|sural|plantar', description: "Le plus gros nerf du corps : il descend à l'arrière de la cuisse jusqu'au pied." },

  // Vaisseaux (calque à valider)
  { id: 'aorte', nom: 'Aorte', calque: 'vaisseaux', categorie: 'Artères', motif: 'aorta$|arch of aorta', description: 'La plus grosse artère : elle part du cœur et distribue le sang oxygéné à tout le corps.' },
  { id: 'carotides', nom: 'Artères carotides', calque: 'vaisseaux', categorie: 'Artères', motif: 'carotid artery$', description: 'Artères du cou qui irriguent la tête et le cerveau.' },
  { id: 'arteres-femorales', nom: 'Artères fémorales', calque: 'vaisseaux', categorie: 'Artères', motif: '^(left |right )femoral artery$', description: 'Artères principales de la cuisse.' },
  { id: 'veines-caves', nom: 'Veines caves', calque: 'vaisseaux', categorie: 'Veines', motif: 'vena cava$', description: 'Les deux grosses veines qui ramènent le sang au cœur.' },
  { id: 'jugulaires', nom: 'Veines jugulaires internes', calque: 'vaisseaux', categorie: 'Veines', motif: 'internal jugular vein$', description: 'Veines du cou qui ramènent le sang de la tête.' },
];
// COMMIT-FIN J1-SE1
