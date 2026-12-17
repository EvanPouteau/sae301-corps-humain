const m=[["description","Description"],["role","R\xF4le"],["position","Position"],["note","Note du profil"]],b=500,f={sportif:"sportif",etudiant:"\xE9tudiant",curieux:"curieux"};let i=null;function s(e){return`<svg class="icone" aria-hidden="true" focusable="false"><use href="${document.querySelector('meta[name="base-url"]').content}assets/svg/icones.svg#${e}"></use></svg>`}function h(){const e=document.createElement("dialog");e.className="modale",e.setAttribute("aria-labelledby","titre-signalement"),e.innerHTML=`
    <form method="dialog" novalidate>
      <p class="surtitre">Signaler une erreur</p>
      <h2 id="titre-signalement"></h2>
      <button type="button" class="bouton bouton--icone modale__fermer" data-annuler>${s("croix")}<span class="visuellement-cache">Fermer</span></button>
      <p class="alerte alerte--erreur" data-erreur-formulaire role="alert" hidden tabindex="-1"></p>
      <fieldset class="champ">
        <legend>Partie concern\xE9e</legend>
        <div class="puces">
          ${m.map(([r,a],c)=>`<label class="puce"><input type="radio" name="partie" value="${r}"${c===0?" checked":""}>${s("coche")}${a}</label>`).join("")}
        </div>
      </fieldset>
      <div class="champ">
        <p class="champ__libelle">Texte actuel</p>
        <p class="alerte" data-texte-actuel></p>
      </div>
      <div class="champ">
        <label for="correction">Correction propos\xE9e <span class="obligatoire" aria-hidden="true">*</span></label>
        <textarea id="correction" name="correction" required maxlength="500" aria-describedby="compteur-correction erreur-correction"></textarea>
        <p class="champ__aide" id="compteur-correction" aria-live="polite">0 / 500 caract\xE8res</p>
        <p class="champ__erreur" id="erreur-correction"></p>
      </div>
      <div class="champ">
        <label for="source">Source (facultatif)</label>
        <input id="source" name="source" type="text" maxlength="255" placeholder="https://\u2026" aria-describedby="aide-source erreur-source">
        <p class="champ__aide" id="aide-source">Manuel, article, site institutionnel.</p>
        <p class="champ__erreur" id="erreur-source"></p>
      </div>
      <div class="alerte">${s("info")}<p><strong>Comment c'est trait\xE9 ?</strong> L'\xE9quipe relit votre signalement. Vous suivez son statut dans Mon carnet.</p></div>
      <div class="ligne" style="justify-content: flex-end; margin-top: 24px">
        <button type="button" class="bouton bouton--secondaire" data-annuler>Annuler</button>
        <button type="submit" class="bouton" data-envoyer>${s("drapeau")}Envoyer le signalement</button>
      </div>
    </form>`,document.body.append(e);const t=e.querySelector("form"),n=t.elements.correction,o=e.querySelector("#compteur-correction");n.addEventListener("input",()=>{o.textContent=`${n.value.length} / 500 caract\xE8res`});for(const r of e.querySelectorAll("[data-annuler]"))r.addEventListener("click",()=>e.close());for(const r of t.elements.partie)r.addEventListener("change",()=>u(e));return t.addEventListener("submit",r=>{r.preventDefault(),v(e)}),e}function u(e){const{fiche:t}=e.dataset.fiche?{fiche:JSON.parse(e.dataset.fiche)}:{fiche:null},n=e.querySelector('input[name="partie"]:checked').value,o={description:t?.description,role:t?.role,position:t?.position,note:t?.note?.texte};e.querySelector("[data-texte-actuel]").textContent=o[n]||"Pas encore de texte pour cette partie."}async function v(e){const t=e.querySelector("form"),n=JSON.parse(e.dataset.fiche),o=t.elements.partie.value,r=o==="description"?n.niveau==="detaille"&&n.description_detaillee?"description_detaillee":"description_courte":o,a=t.querySelector("[data-envoyer]");a.disabled=!0;const c=await window.appelApi("api/signalement.php",{methode:"POST",donnees:{structure_id:n.id,champ:r,profil:n.profil,correction:t.elements.correction.value,source:t.elements.source.value}});if(a.disabled=!1,c.statut===401){const d=document.querySelector('meta[name="base-url"]').content,p=encodeURIComponent(window.location.pathname+window.location.search),l=t.querySelector("[data-erreur-formulaire]");l.hidden=!1,l.innerHTML=`Connectez-vous pour signaler une erreur. <a href="${d}public/connexion.php?retour=${p}">Se connecter</a>`,l.focus();return}window.afficherErreurs(t,c),c.ok&&(e.close(),window.annoncer("Merci ! Votre signalement a bien \xE9t\xE9 envoy\xE9."),document.dispatchEvent(new CustomEvent("signalement",{detail:c.data})))}export async function ouvrirSignalement(e){i??=h();const t=window.Prefs.lire(),n=await window.appelApi(`api/structure.php?id=${e}&profil=${t.profil}&niveau=${t.niveau}`);if(!n.ok){window.annoncer(n.erreur);return}const o=n.data;i.dataset.fiche=JSON.stringify(o),i.querySelector("#titre-signalement").textContent=o.nom;const r=i.querySelector("form");r.reset(),window.afficherErreurs(r,{ok:!0}),i.querySelector("#compteur-correction").textContent="0 / 500 caract\xE8res";const a=r.querySelector('input[value="note"]').closest(".puce");a.hidden=!o.note,a.lastChild.textContent=`Note du profil ${f[o.profil]??""}`.trim(),u(i),i.showModal(),r.elements.correction.focus()}
