<?php
// admin/moderation.php : modération de l'administration.
// Propriétaire : Manon · A4 et A5 (modération) · écrans 07 et M8

// COMMIT-DEBUT J1 · Page « Modération » (gabarit de l'administration)
require dirname(__DIR__) . '/includes/init.php';
require __DIR__ . '/gabarit.php';
admin_debut('Modération', 'moderation');
?>
<header class="admin__entete">
  <div>
    <h1>Modération</h1>
    <p class="meta">Parcours proposés et signalements d'erreur. Délai cible : 48 h.</p>
  </div>
</header>
<?php /* COMMIT-FIN J1 */ ?>

<?php /* COMMIT-DEBUT J4 · File de modération : parcours proposés et signalements, décision (A4, A5) */ ?>
<?php
/** « Visiteur « ines.martin » » : seule la partie avant @ est montrée (minimisation des données). */
function pseudo_auteur(?string $email): string
{
    return $email !== null ? 'Visiteur « ' . strstr($email, '@', true) . ' »' : 'Compte supprimé';
}

/** Date courte jj/mm à hh:mm, comme sur la maquette. */
function date_moderation(string $date): string
{
    return date('d/m à H:i', strtotime($date));
}

// Une seule file, triée de la plus ancienne à la plus récente : on traite d'abord ce qui attend depuis longtemps.
$elements = [];
foreach (Parcours::lireParStatut(['en_attente', 'publie', 'refuse']) as $p) {
    if ($p->getAuteurId() === null) {
        continue;
    }
    $d = $p->toArray();
    $elements[] = ['type' => 'parcours', 'id' => $d['id'], 'titre' => '« ' . $d['titre'] . ' »', 'statut' => $d['statut'],
        'attente' => $d['statut'] === 'en_attente', 'date' => $d['date_maj'],
        'auteur' => pseudo_auteur(Utilisateur::lire($p->getAuteurId())?->getEmail()), 'donnees' => $d];
}
foreach (Signalement::lireTous() as $sg) {
    $d = $sg->toArray();
    $elements[] = ['type' => 'signalement', 'id' => $d['id'], 'titre' => 'Signalement · ' . $d['structure'],
        'statut' => ['en_attente' => 'signale', 'accepte' => 'publie', 'refuse' => 'refuse'][$d['statut']],
        'attente' => $d['statut'] === 'en_attente', 'date' => $d['date_creation'],
        'auteur' => pseudo_auteur($d['auteur']), 'donnees' => $d];
}
usort($elements, fn ($a, $b) => strcmp($a['date'], $b['date']));

$filtres = [
    'tout' => ['Tout', fn ($el) => $el['attente']],
    'parcours' => ['Parcours', fn ($el) => $el['attente'] && $el['type'] === 'parcours'],
    'signalements' => ['Signalements', fn ($el) => $el['attente'] && $el['type'] === 'signalement'],
    'historique' => ['Historique', fn ($el) => !$el['attente']],
];
$filtre = array_key_exists($_GET['filtre'] ?? '', $filtres) ? $_GET['filtre'] : 'tout';
$liste = array_values(array_filter($elements, $filtres[$filtre][1]));

// Élément ouvert : celui demandé (?parcours= ou ?signalement=), sinon le premier de la liste.
$ouvert = $liste[0] ?? null;
foreach ($elements as $el) {
    if ((int) ($_GET[$el['type']] ?? 0) === $el['id']) {
        $ouvert = $el;
    }
}
?>
<div class="puces moderation__filtres" role="group" aria-label="Filtrer la file">
<?php foreach ($filtres as $cle => [$libelle, $test]): $n = count(array_filter($elements, $test)); ?>
  <a class="puce" href="<?= e(url('admin/moderation.php?filtre=' . $cle)) ?>"<?= $cle === $filtre ? ' aria-current="true"' : '' ?>><?= icone('coche') ?><?= e($libelle) ?><?= $cle !== 'historique' ? ' (' . $n . ')' : '' ?></a>
<?php endforeach; ?>
</div>

<div class="moderation">
<?php if (!$liste && $ouvert === null): ?>
  <p class="carte moderation__vide"><?= icone('coche') ?> Rien à traiter : la file est vide.</p>
<?php else: ?>
  <ul class="moderation__liste" aria-label="File de modération">
<?php foreach ($liste as $el): ?>
    <li>
      <a class="carte moderation__item" href="<?= e(url('admin/moderation.php?filtre=' . $filtre . '&' . $el['type'] . '=' . $el['id'])) ?>"<?= $ouvert === $el ? ' aria-current="true"' : '' ?>>
        <?= icone($el['type'] === 'parcours' ? 'parcours' : 'drapeau') ?>
        <span>
          <strong><?= e($el['titre']) ?></strong>
          <span class="meta"><?= e($el['auteur']) ?> · <?= e(date_moderation($el['date'])) ?></span>
          <?= badge_statut($el['statut']) ?>
        </span>
        <?= icone('chevron-droite') ?>
      </a>
    </li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php if ($ouvert !== null): $d = $ouvert['donnees']; ?>
  <section class="carte moderation__detail" aria-labelledby="titre-detail" data-decision="<?= e($ouvert['type']) ?>" data-id="<?= (int) $ouvert['id'] ?>">
<?php if ($ouvert['type'] === 'signalement'): $structure = Structure::lire($d['structure_id']); ?>
    <p class="surtitre">Signalement · calque <?= e(mb_strtolower(LIBELLES['calque'][$structure->getCalque()])) ?></p>
    <div class="moderation__titre">
      <h2 id="titre-detail" tabindex="-1"><?= e($d['structure']) ?> · partie « <?= e($d['champ_libelle']) ?> »<?= $d['profil'] ? ' (' . e(mb_strtolower(LIBELLES['profil'][$d['profil']])) . ')' : '' ?></h2>
      <?= badge_statut($ouvert['statut']) ?>
    </div>
    <p class="meta moderation__meta"><?= icone('utilisateur', 'icone--petite') ?><?= e($ouvert['auteur']) ?> <?= icone('horloge', 'icone--petite') ?>Reçu le <?= e(date_moderation($d['date_creation'])) ?></p>
    <div class="moderation__comparaison">
      <div class="moderation__texte"><h3>Texte actuel</h3><p>« <?= e($d['texte_actuel'] ?? '(vide)') ?> »</p></div>
      <div class="moderation__texte moderation__texte--propose"><h3>Correction proposée</h3><p>« <?= e($d['correction']) ?> »</p></div>
    </div>
<?php if ($d['source']): ?>
    <p class="meta"><?= icone('info', 'icone--petite') ?>Source jointe : <?= e($d['source']) ?>
<?php if (preg_match('#^https?://#', $d['source'])): ?>
      <a href="<?= e($d['source']) ?>" rel="noopener noreferrer" target="_blank">Ouvrir<span class="visuellement-cache"> la source (nouvel onglet)</span></a>
<?php endif; ?>
    </p>
<?php endif; ?>
    <div class="moderation__actions">
      <a class="bouton bouton--texte" href="<?= e(url('admin/structures.php?id=' . $d['structure_id'] . '#formulaire-structure')) ?>">Éditer la fiche</a>
<?php else: ?>
    <p class="surtitre">Parcours proposé · profil <?= e(mb_strtolower(LIBELLES['profil'][$d['profil_cible']])) ?></p>
    <div class="moderation__titre">
      <h2 id="titre-detail" tabindex="-1"><?= e($d['titre']) ?></h2>
      <?= badge_statut($ouvert['statut']) ?>
    </div>
    <p class="meta moderation__meta"><?= icone('utilisateur', 'icone--petite') ?><?= e($ouvert['auteur']) ?> <?= icone('horloge', 'icone--petite') ?><?= e(LIBELLES['duree'][$d['duree']]) ?> · <?= $d['nombre_etapes'] ?> étapes · mis à jour le <?= e(date_moderation($d['date_maj'])) ?></p>
    <ol class="moderation__etapes">
<?php foreach ($d['etapes'] as $etape): ?>
      <li><strong><?= e($etape['nom']) ?></strong><?php if ($etape['commentaire']): ?> — <?= e($etape['commentaire']) ?><?php endif; ?></li>
<?php endforeach; ?>
    </ol>
    <div class="moderation__actions">
      <span></span>
<?php endif; ?>
<?php if ($ouvert['attente']): ?>
      <button type="button" class="bouton bouton--danger" data-decider="refuser"><?= icone('croix') ?>Refuser</button>
      <button type="button" class="bouton" data-decider="valider"><?= icone('coche') ?>Valider</button>
<?php endif; ?>
    </div>
    <p class="alerte alerte--erreur" data-erreur-decision role="alert" hidden></p>
  </section>
<?php endif; ?>
</div>
<?php /* COMMIT-FIN J4 */ ?>
<?php admin_fin(); ?>
