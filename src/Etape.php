<?php
// src/Etape.php : étape d'un parcours (une structure, sa place dans l'ordre, un commentaire).
// Propriétaire : Dorian · V5 (parcours guidé), V8 (création de parcours) · règle 5 (ordre unique)

class Etape
{
    // COMMIT-DEBUT J2-DO2 · Etape : lecture des étapes d'un parcours, avec leur structure
    private int $id;
    private int $parcoursId;
    private int $structureId;
    private int $ordre;
    private ?string $commentaire;
    private string $structureNom;
    private string $idSvg;
    private string $calque;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->parcoursId = (int) $ligne['parcours_id'];
        $this->structureId = (int) $ligne['structure_id'];
        $this->ordre = (int) $ligne['ordre'];
        $this->commentaire = $ligne['commentaire'];
        $this->structureNom = $ligne['structure_nom'];
        $this->idSvg = $ligne['id_svg'];
        $this->calque = $ligne['calque'];
    }

    public function getStructureId(): int { return $this->structureId; }
    public function getOrdre(): int { return $this->ordre; }

    /** Étapes d'un parcours dans l'ordre, avec le nom, l'id 3D et le calque de leur structure. */
    public static function lireDuParcours(int $parcoursId): array
    {
        $lignes = Database::getInstance()->executer(
            'SELECT e.*, s.nom AS structure_nom, s.id_svg, c.calque
             FROM etape e
             JOIN structure s ON s.id = e.structure_id
             JOIN categorie c ON c.id = s.categorie_id
             WHERE e.parcours_id = ?
             ORDER BY e.ordre',
            [$parcoursId]
        )->fetchAll();
        return array_map(fn ($l) => new Etape($l), $lignes);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'ordre' => $this->ordre,
            'structure_id' => $this->structureId,
            'nom' => $this->structureNom,
            'id_svg' => $this->idSvg,
            'calque' => $this->calque,
            'commentaire' => $this->commentaire,
        ];
    }
    // COMMIT-FIN J2-DO2
}