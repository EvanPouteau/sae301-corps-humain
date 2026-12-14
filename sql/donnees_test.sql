-- donnees_test.sql : jeu de données de la SAÉ 301 insideOut – Visite du corps humain
-- Généré le 11/12/2026 à partir du classeur « SAE301 Donnees textuelles.xlsx ».
-- À importer sur une base vide, juste après sql/creation.sql (tables du rendu intermédiaire).
-- Contenu : 17 catégories, 58 structures, 174 notes par profil,
-- 4 parcours (3 officiels), 3 comptes de test, favoris et signalements de test.
-- Les mots de passe de test sont dans le classeur (onglet « Comptes de test ») : à changer avant la mise en ligne.

SET NAMES utf8mb4;
START TRANSACTION;

-- Catégories du glossaire (premier niveau, une par groupe de structures)
INSERT INTO categorie (id, nom, parent_id, calque) VALUES
  (1, 'Tête', NULL, 'squelette'),
  (2, 'Tronc', NULL, 'squelette'),
  (3, 'Membre supérieur', NULL, 'squelette'),
  (4, 'Membre inférieur', NULL, 'squelette'),
  (5, 'Cou', NULL, 'muscles'),
  (6, 'Dos', NULL, 'muscles'),
  (7, 'Épaule et bras', NULL, 'muscles'),
  (8, 'Tronc', NULL, 'muscles'),
  (9, 'Hanche et cuisse', NULL, 'muscles'),
  (10, 'Jambe', NULL, 'muscles'),
  (11, 'Respiration', NULL, 'organes'),
  (12, 'Circulation', NULL, 'organes'),
  (13, 'Digestion', NULL, 'organes'),
  (14, 'Élimination', NULL, 'organes'),
  (15, 'Système nerveux central', NULL, 'systeme_nerveux'),
  (16, 'Nerfs du tronc', NULL, 'systeme_nerveux'),
  (17, 'Nerfs des membres', NULL, 'systeme_nerveux');

-- Structures (id_svg = identifiant commun au corps SVG ou 3D)
INSERT INTO structure (id, nom, id_svg, id_source, categorie_id, description_courte, description_detaillee, role, position) VALUES
  (1, 'Crâne', 'crane', NULL, 1, 'Boîte osseuse qui protège l''encéphale et porte le visage.', 'Le crâne réunit 22 os soudés entre eux, à l''exception de la mandibule. Les 8 os du neurocrâne (frontal, pariétaux, temporaux, occipital, sphénoïde, ethmoïde) forment une boîte autour de l''encéphale. Les 14 os du visage (maxillaires, zygomatiques, os nasaux…) délimitent les orbites, les fosses nasales et la bouche. Chez l''adulte, les os sont unis par des sutures immobiles.', 'Il protège l''encéphale et les organes des sens, et sert d''attache aux muscles de la mastication et de la mimique.', 'Au sommet du corps, posé sur la première vertèbre cervicale (l''atlas).'),
  (2, 'Mandibule', 'mandibule', NULL, 1, 'Seul os mobile du crâne : la mâchoire inférieure, qui permet de mastiquer et de parler.', 'La mandibule est un os en forme de U formé d''un corps horizontal, qui porte les dents inférieures, et de deux branches verticales. Elle s''articule avec l''os temporal au niveau de l''articulation temporo-mandibulaire, juste devant l''oreille. C''est l''os le plus solide du visage.', 'Elle s''abaisse et s''élève pour ouvrir la bouche, mastiquer et articuler les mots.', 'Bas du visage, sous le maxillaire ; ses branches remontent jusque devant les oreilles.'),
  (3, 'Colonne vertébrale', 'colonne-vertebrale', NULL, 2, 'Empilement de 24 vertèbres et du sacrum, séparés par des disques : elle soutient le tronc et protège la moelle épinière.', 'La colonne compte 7 vertèbres cervicales, 12 thoraciques et 5 lombaires, puis le sacrum et le coccyx. Entre deux vertèbres, un disque intervertébral amortit les chocs. Vue de profil, elle dessine quatre courbures (lordoses cervicale et lombaire, cyphoses thoracique et sacrée) qui répartissent le poids du corps.', 'Elle porte la tête et le tronc, permet de se pencher et de tourner, et protège la moelle épinière dans le canal vertébral.', 'Axe central du dos, du crâne jusqu''au bassin.'),
  (4, 'Côtes', 'cotes', NULL, 2, '12 paires d’os courbes qui forment la cage thoracique autour du cœur et des poumons.', 'Les côtes s''articulent à l''arrière avec les vertèbres thoraciques. Les 7 premières paires (vraies côtes) rejoignent directement le sternum par un cartilage. Les 8e à 10e (fausses côtes) s''y relient indirectement, et les 11e et 12e (côtes flottantes) restent libres à l''avant.', 'Elles protègent le cœur, les poumons et une partie du foie, et se soulèvent à chaque inspiration.', 'Autour du thorax, entre le cou et le haut de l''abdomen.'),
  (5, 'Sternum', 'sternum', NULL, 2, 'Os plat au centre de la poitrine, sur lequel s’attachent les côtes.', 'Le sternum comprend trois parties : le manubrium en haut, le corps au milieu et le processus xiphoïde en bas. Les clavicules s''articulent avec le manubrium, et les cartilages des vraies côtes avec ses bords.', 'Il ferme la cage thoracique à l''avant et protège le cœur.', 'Au milieu de la poitrine, juste sous la peau.'),
  (6, 'Clavicule', 'clavicule', NULL, 3, 'Os en S qui relie le sternum à l''omoplate et maintient l''épaule écartée.', 'La clavicule est un os long et horizontal en forme de S. Son extrémité médiale s''articule avec le sternum, son extrémité latérale avec l''acromion de la scapula. C''est le seul lien osseux entre le bras et le tronc.', 'Elle maintient l''épaule à distance du thorax et transmet au tronc les forces reçues par le bras.', 'À la base du cou, à l''avant, du sternum jusqu''à l''épaule.'),
  (7, 'Omoplate (scapula)', 'omoplate', NULL, 3, 'Os plat du dos sur lequel s''articule le bras.', 'La scapula est un os plat et triangulaire plaqué contre l''arrière des côtes. Sa cavité glénoïdale reçoit la tête de l''humérus pour former l''articulation de l''épaule. Son épine se prolonge par l''acromion, qui forme le relief de l''épaule.', 'Elle sert de base mobile au bras et d''attache à de nombreux muscles de l''épaule et du dos.', 'Haut du dos, de chaque côté de la colonne, entre la 2e et la 7e côte.'),
  (8, 'Humérus', 'humerus', NULL, 3, 'Os du bras, entre l''épaule et le coude.', 'L''humérus est l''os long du bras. Sa tête arrondie s''articule avec la scapula à l''épaule ; en bas, il s''articule avec le radius et l''ulna au coude. Le long de son corps passe le nerf radial.', 'Il porte le bras et sert d''attache aux muscles de l''épaule et du coude (deltoïde, biceps, triceps).', 'Dans le bras, de l''épaule jusqu''au coude.'),
  (9, 'Radius', 'radius', NULL, 3, 'Os de l''avant-bras du côté du pouce ; il tourne autour de l''ulna pour retourner la main.', 'Le radius est l''os latéral de l''avant-bras. Mince près du coude, il s''élargit vers le poignet, où il s''articule avec les os du carpe. En tournant autour de l''ulna, il fait passer la paume vers le haut (supination) ou vers le bas (pronation).', 'Il permet de tourner la main et transmet au bras les appuis reçus par le poignet.', 'Avant-bras, du côté du pouce.'),
  (10, 'Ulna (cubitus)', 'ulna', NULL, 3, 'Os de l''avant-bras du côté du petit doigt ; il forme la pointe du coude.', 'L''ulna (ancien nom : cubitus) est l''os médial de l''avant-bras. Son extrémité haute, l''olécrane, forme la pointe du coude et s''emboîte dans l''humérus. Elle reste fixe pendant que le radius tourne autour d''elle.', 'Elle forme l''articulation du coude avec l''humérus et sert de point d''appui au radius.', 'Avant-bras, du côté du petit doigt.'),
  (11, 'Os de la main', 'main', NULL, 3, 'Carpe, métacarpes et phalanges : 27 os par main.', 'La main compte 8 os du carpe (le poignet), 5 métacarpiens (la paume) et 14 phalanges (les doigts) : 3 par doigt et 2 pour le pouce. Le pouce, opposable, peut toucher l''extrémité des autres doigts.', 'Elle permet de saisir, de manipuler finement et de toucher.', 'À l''extrémité de l''avant-bras.'),
  (12, 'Bassin (os coxaux)', 'bassin', NULL, 2, 'Ceinture osseuse qui relie la colonne aux membres inférieurs et porte le poids du tronc.', 'Le bassin est formé des deux os coxaux, du sacrum et du coccyx. Chaque os coxal résulte de la soudure de trois os : ilium, ischium et pubis. Sa cavité, l''acétabulum, reçoit la tête du fémur. Le bassin de la femme est en général plus large et plus évasé que celui de l''homme.', 'Il transmet le poids du haut du corps aux jambes et protège les organes du petit bassin (vessie, rectum).', 'Bas du tronc, entre la colonne et les cuisses.'),
  (13, 'Fémur', 'femur', NULL, 4, 'Os de la cuisse, le plus long et le plus solide du corps.', 'Le fémur est l''os le plus long du corps. Il relie la hanche au genou. Sa tête s''emboîte dans le bassin ; son col, oblique, la relie au corps de l''os. En bas, ses deux condyles s''articulent avec le tibia et la rotule.', 'Il porte le poids du corps et sert de levier aux muscles de la cuisse pour marcher, courir et sauter.', 'Dans la cuisse, de la hanche jusqu''au genou.'),
  (14, 'Rotule (patella)', 'rotule', NULL, 4, 'Petit os devant le genou, dans le tendon du quadriceps.', 'La patella (ancien nom : rotule) est un os sésamoïde : elle se forme dans le tendon du quadriceps. Elle glisse dans un sillon à l''avant du fémur quand le genou se plie et se tend.', 'Elle protège l''avant du genou et augmente l''efficacité du quadriceps pour tendre la jambe.', 'Devant le genou.'),
  (15, 'Tibia', 'tibia', NULL, 4, 'Os principal de la jambe, qui porte le poids du corps.', 'Le tibia est l''os médial et le plus gros de la jambe. En haut, son plateau s''articule avec le fémur ; en bas, il forme avec la fibula la mortaise qui reçoit le talus à la cheville. Son bord antérieur se sent sous la peau.', 'Il transmet le poids du corps du genou à la cheville.', 'Jambe, côté intérieur, du genou à la cheville.'),
  (16, 'Fibula (péroné)', 'fibula', NULL, 4, 'Os fin de la jambe, à côté du tibia ; il stabilise la cheville.', 'La fibula (ancien nom : péroné) est l''os long et fin situé sur le côté externe de la jambe. Elle ne porte presque pas de poids, mais sa partie basse, la malléole latérale, verrouille la cheville sur le côté.', 'Elle stabilise la cheville et sert d''attache à des muscles de la jambe.', 'Jambe, côté extérieur, parallèle au tibia.'),
  (17, 'Os du pied', 'pied', NULL, 4, 'Tarse, métatarses et phalanges : 26 os par pied.', 'Le pied compte 7 os du tarse (dont le talus et le calcanéus, l''os du talon), 5 métatarsiens et 14 phalanges. Ces os forment des voûtes qui amortissent les chocs et répartissent le poids du corps.', 'Il porte le poids du corps, amortit chaque pas et propulse la marche.', 'À l''extrémité de la jambe, sous la cheville.'),
  (18, 'Sterno-cléido-mastoïdien', 'sterno-cleido-mastoidien', NULL, 5, 'Muscle du cou qui tourne et fléchit la tête.', 'Le sterno-cléido-mastoïdien part du sternum et de la clavicule et monte jusqu''au processus mastoïde, derrière l''oreille. Il dessine une corde oblique bien visible quand on tourne la tête.', 'Il tourne la tête du côté opposé et la penche vers l''avant quand les deux muscles travaillent ensemble.', 'Sur le côté du cou, du haut du sternum jusque derrière l''oreille.'),
  (19, 'Trapèze', 'trapeze', NULL, 6, 'Grand muscle du haut du dos qui élève et rapproche les omoplates.', 'Le trapèze est un grand muscle plat en forme de losange qui couvre la nuque et le haut du dos. Ses fibres supérieures, moyennes et inférieures n''ont pas la même action, ce qui permet des mouvements variés de l''omoplate.', 'Il élève les épaules (haussement), rapproche les omoplates et les fait tourner pour lever le bras.', 'Haut du dos et nuque, de la base du crâne jusqu''au milieu du dos.'),
  (20, 'Rhomboïdes', 'rhomboides', NULL, 6, 'Muscles entre la colonne et les omoplates, qu’ils rapprochent.', 'Les rhomboïdes (petit et grand) sont deux muscles plats situés sous le trapèze. Ils relient les vertèbres au bord interne de l''omoplate.', 'Ils rapprochent les omoplates de la colonne et les maintiennent plaquées contre le thorax.', 'Haut du dos, entre la colonne et les omoplates, sous le trapèze.'),
  (21, 'Grand dorsal', 'grand-dorsal', NULL, 6, 'Le plus large muscle du dos : il tire le bras vers le bas et vers l’arrière.', 'Le grand dorsal est un muscle plat et triangulaire qui couvre le bas et les côtés du dos. Il part des vertèbres et du bassin et converge vers un tendon fixé sur l''humérus.', 'Il tire le bras vers le bas et vers l''arrière, et le fait tourner vers l''intérieur.', 'Bas et côtés du dos, du bassin jusqu''à l''aisselle.'),
  (22, 'Deltoïde', 'deltoide', NULL, 7, 'Muscle qui arrondit l''épaule et lève le bras sur le côté.', 'Le deltoïde est un muscle épais en forme de triangle qui recouvre l''épaule. Il a trois parties : antérieure, moyenne et postérieure, qui déplacent le bras vers l''avant, sur le côté et vers l''arrière.', 'Il lève le bras sur le côté (abduction), et le porte vers l''avant ou vers l''arrière.', 'Recouvre l''épaule, de la clavicule et de l''omoplate jusqu''au tiers du bras.'),
  (23, 'Grand pectoral', 'grand-pectoral', NULL, 8, 'Muscle de la poitrine qui rapproche le bras du corps et le pousse vers l’avant.', 'Le grand pectoral est un large muscle en éventail qui couvre le haut de la poitrine. Ses fibres partent de la clavicule, du sternum et des côtes, et convergent vers un tendon fixé sur l''humérus.', 'Il rapproche le bras du corps, le porte vers l''avant et le fait tourner vers l''intérieur.', 'Haut de la poitrine, du sternum jusqu''à l''avant de l''épaule.'),
  (24, 'Dentelé antérieur', 'dentele-anterieur', NULL, 8, 'Muscle en dents de scie sur les côtes, qui plaque l’omoplate contre le thorax.', 'Le dentelé antérieur s''attache par des digitations sur les 8 à 10 premières côtes, ce qui lui donne son aspect en dents de scie. Il passe sous l''omoplate et se fixe sur son bord interne.', 'Il plaque l''omoplate contre le thorax et l''avance ; il aide à lever le bras au-dessus de la tête.', 'Sur le côté du thorax, sous l''aisselle.'),
  (25, 'Diaphragme', 'diaphragme', NULL, 8, 'Muscle en coupole sous les poumons : c’est le principal muscle de la respiration.', 'Le diaphragme est une fine cloison musculaire en forme de dôme qui sépare le thorax de l''abdomen. Il est traversé par l''œsophage, l''aorte et la veine cave inférieure. En se contractant, il s''abaisse et fait entrer l''air dans les poumons.', 'Il assure l''essentiel de l''inspiration en agrandissant le thorax vers le bas.', 'Entre le thorax et l''abdomen, sous les poumons et le cœur, au-dessus du foie et de l''estomac.'),
  (26, 'Oblique externe de l''abdomen', 'obliques', NULL, 8, 'Muscle des flancs qui tourne et incline le tronc.', 'L''oblique externe est le plus superficiel des muscles larges de l''abdomen. Ses fibres descendent en oblique vers l''avant, comme des mains dans les poches. Il se prolonge par une large aponévrose vers la ligne médiane.', 'Il tourne et incline le tronc, fléchit le buste et maintient les organes de l''abdomen.', 'Sur les flancs, des côtes inférieures jusqu''au bassin.'),
  (27, 'Grand droit de l''abdomen', 'grand-droit-abdomen', NULL, 8, 'Les « abdos » : il fléchit le tronc et maintient les organes.', 'Le grand droit de l''abdomen est un long muscle plat de chaque côté de la ligne médiane, du sternum au pubis. Des bandes tendineuses le divisent en plusieurs ventres, d''où l''aspect en « tablette de chocolat ».', 'Il fléchit le tronc (enroulement du buste) et soutient la paroi de l''abdomen.', 'Devant l''abdomen, de chaque côté de la ligne médiane.'),
  (28, 'Biceps brachial', 'biceps-brachial', NULL, 7, 'Muscle à l''avant du bras qui fléchit le coude et tourne l''avant-bras.', 'Le biceps brachial a deux chefs, long et court, qui partent de l''omoplate et se réunissent en un tendon fixé sur le radius. Il croise donc deux articulations : l''épaule et le coude.', 'Il fléchit le coude et fait tourner l''avant-bras paume vers le haut (supination).', 'Face avant du bras, entre l''épaule et le coude, au-dessus du brachial.'),
  (29, 'Brachial', 'brachial', NULL, 7, 'Muscle sous le biceps, principal fléchisseur du coude.', 'Le brachial est un muscle large situé sous le biceps, contre l''humérus. Il ne croise que le coude et s''attache sur l''ulna : il fléchit le coude quelle que soit la position de la main.', 'Il fléchit le coude, paume vers le haut comme vers le bas.', 'Face avant du bras, sous le biceps, au-dessus du coude.'),
  (30, 'Triceps brachial', 'triceps-brachial', NULL, 7, 'Muscle à l''arrière du bras qui tend le coude.', 'Opposé du biceps, il tend le coude. Le triceps brachial occupe tout l''arrière du bras et compte trois chefs : long, latéral et médial. Ils se rejoignent en un tendon fixé sur l''olécrane de l''ulna.', 'Il tend le coude ; son chef long aide aussi à ramener le bras vers l''arrière.', 'Face arrière du bras, de l''épaule jusqu''au coude.'),
  (31, 'Muscles de l''avant-bras', 'muscles-avant-bras', NULL, 7, 'Fléchisseurs et extenseurs qui bougent le poignet et les doigts.', 'L''avant-bras compte une vingtaine de muscles. Les fléchisseurs, sur la face avant, plient le poignet et les doigts ; les extenseurs, sur la face arrière, les tendent. Leurs longs tendons passent au poignet et vont jusqu''aux doigts.', 'Ils plient et tendent le poignet et les doigts, et tournent l''avant-bras.', 'Avant-bras, entre le coude et le poignet.'),
  (32, 'Grand fessier', 'grand-fessier', NULL, 9, 'Muscle le plus volumineux du corps : il tend la hanche (monter, courir, se relever).', 'Le grand fessier est un muscle épais et quadrilatère qui forme le relief de la fesse. Il part du bassin et du sacrum et se termine sur le fémur et le fascia de la cuisse.', 'Il tend la hanche (ramène la cuisse vers l''arrière) et stabilise le bassin.', 'Fesse, de l''arrière du bassin jusqu''au haut du fémur.'),
  (33, 'Quadriceps', 'quadriceps', NULL, 9, 'Quatre chefs à l''avant de la cuisse qui tendent le genou.', 'Le quadriceps réunit quatre muscles : le droit fémoral, le vaste latéral, le vaste médial et le vaste intermédiaire. Ils se rejoignent en un tendon qui englobe la rotule et se fixe sur le tibia.', 'Il tend le genou ; le droit fémoral aide aussi à plier la hanche.', 'Face avant de la cuisse, de la hanche jusqu''au genou.'),
  (34, 'Sartorius (couturier)', 'sartorius', NULL, 9, 'Le muscle le plus long du corps, en diagonale sur la cuisse.', 'Le sartorius (ancien nom : couturier) est un long muscle en ruban qui croise la cuisse en diagonale, de la hanche jusqu''à l''intérieur du genou.', 'Il fléchit la hanche et le genou, et tourne la cuisse vers l''extérieur.', 'Face avant de la cuisse, en diagonale, de la hanche à l''intérieur du genou.'),
  (35, 'Adducteurs', 'adducteurs', NULL, 9, 'Muscles de l’intérieur de la cuisse qui rapprochent les jambes.', 'Les adducteurs (long, court et grand adducteur, et le gracile) partent du pubis et de l''ischium et se fixent le long du fémur. Ils forment la face interne de la cuisse.', 'Ils rapprochent les cuisses et stabilisent le bassin pendant la marche.', 'Face interne de la cuisse, du pubis jusqu''au genou.'),
  (36, 'Ischio-jambiers', 'ischio-jambiers', NULL, 9, 'Muscles à l''arrière de la cuisse qui fléchissent le genou et tendent la hanche.', 'Les ischio-jambiers réunissent trois muscles : le biceps fémoral, le semi-tendineux et le semi-membraneux. Ils partent de l''ischium et se fixent sous le genou, sur le tibia et la fibula.', 'Ils fléchissent le genou et tendent la hanche.', 'Face arrière de la cuisse, de la fesse jusqu''au genou.'),
  (37, 'Tibial antérieur', 'tibial-anterieur', NULL, 10, 'Muscle devant le tibia qui relève le pied.', 'Le tibial antérieur longe la face externe du tibia. Son tendon passe devant la cheville et se fixe à l''intérieur du pied.', 'Il relève le pied (flexion dorsale) et soutient la voûte plantaire.', 'Devant la jambe, le long du tibia.'),
  (38, 'Gastrocnémien (mollet)', 'gastrocnemien', NULL, 10, 'Muscle du mollet qui pointe le pied et propulse la marche.', 'Le gastrocnémien forme le relief du mollet avec ses deux chefs, médial et latéral. Il part du fémur, au-dessus du genou, et rejoint le tendon d''Achille, fixé sur le calcanéus.', 'Il pointe le pied (flexion plantaire) et aide à fléchir le genou.', 'Arrière de la jambe, du genou jusqu''au talon.'),
  (39, 'Soléaire', 'soleaire', NULL, 10, 'Muscle profond du mollet, sous le gastrocnémien ; il forme avec lui le tendon d’Achille.', 'Le soléaire est un muscle large et plat situé sous le gastrocnémien. Il part du tibia et de la fibula, sous le genou, et rejoint le tendon d''Achille.', 'Il pointe le pied et maintient l''équilibre debout.', 'Arrière de la jambe, sous le gastrocnémien.'),
  (40, 'Trachée et bronches', 'trachee', NULL, 11, 'Conduits qui amènent l''air jusqu''au fond des poumons.', 'La trachée est un tube d''environ 12 cm, renforcé par des anneaux de cartilage en forme de C. Elle se divise en deux bronches principales, qui se ramifient elles-mêmes dans chaque poumon jusqu''aux bronchioles.', 'Elles conduisent l''air du larynx jusqu''aux alvéoles des poumons, et le réchauffent et le filtrent au passage.', 'Dans le cou et le thorax, devant l''œsophage, puis dans les poumons.'),
  (41, 'Poumons', 'poumons', NULL, 11, 'Organes des échanges gazeux : ils font passer l''oxygène dans le sang.', 'Les deux poumons occupent la plus grande partie du thorax. Le poumon droit a trois lobes, le gauche deux, pour laisser la place au cœur. L''air y arrive jusqu''à des millions d''alvéoles, où l''oxygène passe dans le sang et le gaz carbonique en sort.', 'Ils apportent l''oxygène au sang et rejettent le gaz carbonique.', 'Dans le thorax, de chaque côté du cœur, protégés par les côtes.'),
  (42, 'Cœur', 'coeur', NULL, 12, 'Muscle creux qui propulse le sang dans tout le corps, environ 100 000 fois par jour.', 'Le cœur est un muscle creux de la taille d''un poing, divisé en quatre cavités : deux oreillettes et deux ventricules. Le cœur droit envoie le sang vers les poumons, le cœur gauche vers tout le corps. Des valves empêchent le sang de refluer.', 'Il pompe le sang pour apporter oxygène et nutriments à tous les organes.', 'Dans le thorax, entre les deux poumons, légèrement à gauche, derrière le sternum.'),
  (43, 'Foie', 'foie', NULL, 13, 'Plus grosse glande du corps : il filtre le sang, stocke l’énergie et produit la bile.', 'Le foie pèse environ 1,5 kg. Il reçoit le sang chargé des nutriments venus de l''intestin, les transforme et les stocke. Il élimine aussi de nombreuses substances toxiques et produit la bile, stockée dans la vésicule biliaire.', 'Il transforme et stocke les nutriments, neutralise les toxiques et produit la bile qui aide à digérer les graisses.', 'Haut de l''abdomen, à droite, sous le diaphragme et en partie protégé par les côtes.'),
  (44, 'Œsophage', 'oesophage', NULL, 13, 'Tube musculaire qui fait descendre les aliments de la gorge à l’estomac.', 'L''œsophage est un tube d''environ 25 cm qui relie le pharynx à l''estomac. Ses muscles se contractent en vagues (péristaltisme) pour faire avancer la bouchée, même tête en bas. Un sphincter en bas empêche le contenu de l''estomac de remonter.', 'Il transporte les aliments et les boissons jusqu''à l''estomac.', 'Dans le cou puis le thorax, derrière la trachée et le cœur, jusqu''à l''estomac sous le diaphragme.'),
  (45, 'Estomac', 'estomac', NULL, 13, 'Poche qui brasse et commence à digérer les aliments.', 'L''estomac est une poche musculaire en forme de J. Ses parois sécrètent un suc gastrique très acide qui commence la digestion des protéines. Il brasse les aliments pendant plusieurs heures avant de les envoyer dans l''intestin grêle.', 'Il stocke, brasse et commence à digérer les aliments.', 'Haut de l''abdomen, à gauche, sous le diaphragme.'),
  (46, 'Intestin grêle', 'intestin-grele', NULL, 13, 'Long tube replié où les nutriments passent dans le sang.', 'L''intestin grêle mesure plusieurs mètres (environ 3 à 7 m selon les mesures) et se divise en trois parties : duodénum, jéjunum et iléon. Sa paroi est couverte de replis et de villosités qui multiplient la surface d''absorption.', 'Il termine la digestion et absorbe les nutriments, l''eau et les vitamines.', 'Au centre de l''abdomen, encadré par le gros intestin.'),
  (47, 'Gros intestin (côlon)', 'gros-intestin', NULL, 13, 'Il encadre l''intestin grêle, réabsorbe l''eau et forme les selles.', 'Le gros intestin mesure environ 1,5 mètre. Il commence par le cæcum, qui porte l''appendice, puis forme le côlon ascendant, transverse, descendant et sigmoïde, et se termine par le rectum. Il abrite des milliards de bactéries utiles.', 'Il réabsorbe l''eau et les sels, et forme et stocke les selles.', 'Tout autour de l''intestin grêle, comme un cadre dans l''abdomen.'),
  (48, 'Pancréas', 'pancreas', NULL, 13, 'Glande qui produit des sucs digestifs et l’insuline.', 'Le pancréas est une glande allongée située derrière l''estomac. Il produit des enzymes digestives, déversées dans le duodénum, et des hormones comme l''insuline et le glucagon, qui règlent le taux de sucre dans le sang.', 'Il aide à digérer les aliments et règle la glycémie.', 'Haut de l''abdomen, derrière l''estomac, de la boucle du duodénum jusqu''à la rate.'),
  (49, 'Rate', 'rate', NULL, 12, 'Organe qui filtre le sang et participe à l’immunité.', 'La rate est un organe de la taille d''un poing situé en haut à gauche de l''abdomen. Elle élimine les globules rouges usés et contient des globules blancs qui participent à la défense contre les infections.', 'Elle filtre le sang et participe aux défenses immunitaires.', 'Haut de l''abdomen, à gauche, derrière l''estomac, sous les côtes.'),
  (50, 'Reins', 'reins', NULL, 14, 'Deux organes qui filtrent le sang et produisent l''urine.', 'Les reins, en forme de haricot, filtrent environ 180 litres de plasma par jour pour produire 1 à 2 litres d''urine. Chacun contient environ un million de néphrons, les unités de filtration. L''urine descend vers la vessie par les uretères.', 'Ils filtrent le sang, éliminent les déchets et règlent l''eau et les sels du corps.', 'Contre la paroi arrière de l''abdomen, de chaque côté de la colonne, à hauteur des dernières côtes.'),
  (51, 'Vessie', 'vessie', NULL, 14, 'Réservoir qui stocke l''urine.', 'La vessie est un réservoir musculaire qui se remplit d''urine venue des reins par les uretères. Sa paroi s''étire en se remplissant ; elle se vide par l''urètre quand ses muscles se contractent.', 'Elle stocke l''urine puis l''évacue.', 'Bas de l''abdomen, dans le petit bassin, derrière le pubis.'),
  (52, 'Cerveau', 'encephale', NULL, 15, 'Centre de commande : pensée, mouvements volontaires, sens et mémoire.', 'Le cerveau comprend deux hémisphères reliés par le corps calleux. Leur surface, le cortex, est plissée en circonvolutions et organisée en lobes (frontal, pariétal, temporal, occipital). Il contient environ 86 milliards de neurones.', 'Il commande les mouvements volontaires, analyse les sensations, et gère le langage, la mémoire et la pensée.', 'Dans la boîte crânienne, au-dessus du cervelet et du tronc cérébral.'),
  (53, 'Cervelet', 'cervelet', NULL, 15, 'Il coordonne les mouvements et l''équilibre.', 'Le cervelet est situé sous l''arrière du cerveau. Il compare en permanence les mouvements prévus et les mouvements réalisés pour les corriger. Il contient à lui seul plus de la moitié des neurones de l''encéphale.', 'Il coordonne les mouvements, règle l''équilibre et la posture, et participe à l''apprentissage des gestes.', 'Arrière et bas du crâne, sous les lobes occipitaux, derrière le tronc cérébral.'),
  (54, 'Moelle épinière', 'moelle-epiniere', NULL, 15, 'Cordon nerveux dans la colonne qui relie le cerveau au reste du corps.', 'La moelle épinière est un cordon d''environ 45 cm, protégé dans le canal vertébral. Elle transmet les messages entre le cerveau et le corps, et commande seule certains réflexes. 31 paires de nerfs spinaux en partent.', 'Elle transmet les ordres moteurs et les sensations, et gère les réflexes.', 'Dans le canal de la colonne vertébrale, du crâne jusqu''aux premières vertèbres lombaires.'),
  (55, 'Nerfs intercostaux', 'nerfs-intercostaux', NULL, 16, 'Nerfs qui longent les côtes et commandent les muscles de la respiration.', 'Les nerfs intercostaux sont les branches avant des nerfs spinaux thoraciques. Ils courent sous chaque côte, avec une artère et une veine, et innervent les muscles et la peau du thorax et de l''abdomen.', 'Ils commandent les muscles intercostaux et transmettent les sensations du thorax et de l''abdomen.', 'Sous le bord inférieur de chaque côte.'),
  (56, 'Nerfs du bras', 'nerfs-membre-superieur', NULL, 17, 'Plexus brachial et nerfs médian, radial et ulnaire, jusqu’aux doigts.', 'Les nerfs du bras naissent du plexus brachial, un réseau formé par les nerfs spinaux du cou. Le nerf médian commande surtout les fléchisseurs, le radial les extenseurs, l''ulnaire les petits muscles de la main.', 'Ils commandent les muscles du bras et de la main, et transmettent le toucher, la douleur et la température.', 'Du cou et de l''aisselle jusqu''au bout des doigts.'),
  (57, 'Nerf fémoral', 'nerf-femoral', NULL, 17, 'Nerf de l''avant de la cuisse qui commande le quadriceps.', 'Le nerf fémoral naît du plexus lombaire. Il passe sous le ligament inguinal, à l''avant de la hanche, puis se divise pour commander les muscles de l''avant de la cuisse. Une de ses branches, le nerf saphène, descend jusqu''au pied.', 'Il commande le quadriceps et le sartorius, et transmet les sensations de l''avant de la cuisse.', 'Avant de la cuisse, depuis le pli de l''aine.'),
  (58, 'Nerf sciatique', 'nerf-sciatique', NULL, 17, 'Le plus gros nerf du corps : il descend à l''arrière de la cuisse jusqu''au pied.', 'Le nerf sciatique naît du plexus sacré, sort du bassin sous le muscle piriforme et descend à l''arrière de la cuisse. Au-dessus du genou, il se divise en nerf tibial et nerf fibulaire commun, qui commandent la jambe et le pied.', 'Il commande les ischio-jambiers et tous les muscles de la jambe et du pied, et transmet leurs sensations.', 'Arrière de la cuisse, de la fesse jusqu''au creux du genou, puis la jambe et le pied.');

-- Notes par profil (une par structure et par profil)
INSERT INTO note_profil (structure_id, profil, texte) VALUES
  (1, 'sportif', 'Le casque protège ce que le crâne ne peut pas : en vélo ou en sport de contact, il évite les fractures et les commotions.'),
  (1, 'etudiant', 'Distinguez neurocrâne (8 os) et viscérocrâne (14 os). Les sutures principales : coronale, sagittale, lambdoïde.'),
  (1, 'curieux', 'À la naissance, les os du crâne ne sont pas encore soudés : les « fontanelles » laissent la tête se déformer légèrement lors de l''accouchement.'),
  (2, 'sportif', 'Le protège-dents absorbe les chocs reçus sur la mâchoire dans les sports de contact.'),
  (2, 'etudiant', 'Articulation temporo-mandibulaire : articulation synoviale bicondylienne avec un disque articulaire. Muscles élévateurs : masséter, temporal, ptérygoïdien médial.'),
  (2, 'curieux', 'Posez vos doigts devant vos oreilles et ouvrez la bouche : vous sentez bouger l''articulation de la mâchoire.'),
  (3, 'sportif', 'Gardez le dos droit en soulevant une charge : plier les genoux protège les disques lombaires.'),
  (3, 'etudiant', 'Formule vertébrale : C7, T12, L5, sacrum (5 vertèbres soudées), coccyx (3 à 5). Repère : C7, la vertèbre proéminente, se sent à la base du cou.'),
  (3, 'curieux', 'Vous êtes un peu plus grand le matin que le soir : pendant la journée, les disques entre les vertèbres se tassent légèrement.'),
  (4, 'sportif', 'Une respiration ample pendant l''effort soulève toute la cage thoracique : soufflez à l''effort, inspirez au relâchement.'),
  (4, 'etudiant', 'Vraies côtes (1 à 7), fausses côtes (8 à 10), côtes flottantes (11 et 12). Chaque côte s''articule avec le corps vertébral et le processus transverse.'),
  (4, 'curieux', 'Les côtes ne sont pas rigides : leur cartilage les rend élastiques, ce qui leur permet de suivre la respiration.'),
  (5, 'sportif', 'Le grand pectoral s''insère en partie sur le sternum : c''est son point fixe lors des pompes et du développé couché.'),
  (5, 'etudiant', 'Trois parties : manubrium, corps, processus xiphoïde. L''angle sternal (jonction manubrium-corps) repère la 2e côte.'),
  (5, 'curieux', 'Lors d''un massage cardiaque, on appuie sur la moitié inférieure du sternum pour comprimer le cœur.'),
  (6, 'sportif', 'Fréquemment fracturée en cas de chute sur l''épaule ou la main tendue (vélo, ski, rugby).'),
  (6, 'etudiant', 'Articulations sterno-claviculaire et acromio-claviculaire. Ossification : premier os à s''ossifier chez l''embryon.'),
  (6, 'curieux', 'On peut suivre la clavicule du doigt sous la peau sur toute sa longueur.'),
  (7, 'sportif', 'Une omoplate bien stabilisée (trapèze, rhomboïdes, dentelé) protège l''épaule dans les exercices de poussée et de tirage.'),
  (7, 'etudiant', 'Repères : cavité glénoïdale, épine, acromion, processus coracoïde. Elle glisse sur le thorax (articulation scapulo-thoracique).'),
  (7, 'curieux', 'L''omoplate n''est attachée au squelette que par la clavicule : le reste tient grâce aux muscles.'),
  (8, 'sportif', 'Le deltoïde, le biceps et le triceps s''y attachent : c''est le levier de tous les mouvements du bras.'),
  (8, 'etudiant', 'Repères : tête, col chirurgical, tubercules majeur et mineur, tubérosité deltoïdienne, épicondyles médial et latéral.'),
  (8, 'curieux', 'Le « petit juif » qui fait si mal quand on se cogne le coude, c''est le nerf ulnaire qui passe contre l''humérus.'),
  (9, 'sportif', 'Une chute sur la main tendue peut casser l''extrémité basse du radius : c''est la fracture du poignet la plus fréquente.'),
  (9, 'etudiant', 'Articulations radio-ulnaires proximale et distale. Tubérosité radiale : insertion du biceps brachial.'),
  (9, 'curieux', 'Tournez la main paume vers le haut puis vers le bas : c''est le radius qui pivote.'),
  (10, 'sportif', 'L''olécrane est le point d''insertion du triceps : c''est lui qui tend le coude.'),
  (10, 'etudiant', 'Repères : olécrane, processus coronoïde, incisure trochléaire, processus styloïde ulnaire.'),
  (10, 'curieux', 'Quand vous posez le coude sur la table, c''est l''olécrane de l''ulna qui touche.'),
  (11, 'sportif', 'Une bonne prise (barre, raquette, prises d''escalade) sollicite les nombreux petits muscles et tendons de la main.'),
  (11, 'etudiant', 'Carpe : scaphoïde, lunatum, triquetrum, pisiforme, trapèze, trapézoïde, capitatum, hamatum. Le scaphoïde est le plus souvent fracturé.'),
  (11, 'curieux', 'Les deux mains réunies contiennent plus d''un quart des os du corps.'),
  (12, 'sportif', 'Les muscles fessiers et les abdominaux s''y attachent : ils stabilisent le bassin à la course et dans le squat.'),
  (12, 'etudiant', 'Os coxal = ilium + ischium + pubis. Articulations sacro-iliaques et symphyse pubienne. Acétabulum : articulation coxo-fémorale.'),
  (12, 'curieux', 'Quand vous êtes assis, vous reposez sur deux reliefs de l''ischium : les tubérosités ischiatiques.'),
  (13, 'sportif', 'Quadriceps, ischio-jambiers et fessiers tirent sur le fémur : c''est le levier principal du squat et de la course.'),
  (13, 'etudiant', 'Repères : tête, col anatomique, grand et petit trochanters, ligne âpre, condyles médial et latéral.'),
  (13, 'curieux', 'Le fémur mesure environ un quart de la taille d''une personne.'),
  (14, 'sportif', 'Les douleurs sous la rotule sont fréquentes chez les coureurs : renforcer le quadriceps aide à bien la guider.'),
  (14, 'etudiant', 'Os sésamoïde. Ligament patellaire : de la pointe de la patella à la tubérosité tibiale.'),
  (14, 'curieux', 'Les bébés naissent avec une rotule en cartilage, qui ne devient de l''os que vers 3 à 5 ans.'),
  (15, 'sportif', 'Les douleurs le long du tibia chez les coureurs (« périostite ») viennent souvent d''une hausse trop rapide de l''entraînement.'),
  (15, 'etudiant', 'Repères : plateau tibial, tubérosité tibiale, crête antérieure, malléole médiale.'),
  (15, 'curieux', 'La bosse à l''intérieur de la cheville est l''extrémité du tibia : la malléole médiale.'),
  (16, 'sportif', 'Les entorses de la cheville touchent les ligaments attachés à la malléole latérale de la fibula.'),
  (16, 'etudiant', 'Malléole latérale, plus basse que la malléole médiale. Articulations tibio-fibulaires proximale et distale.'),
  (16, 'curieux', 'La bosse à l''extérieur de la cheville est l''extrémité de la fibula.'),
  (17, 'sportif', 'Les voûtes plantaires amortissent les impacts de la course : des chaussures adaptées les soutiennent.'),
  (17, 'etudiant', 'Tarse : talus, calcanéus, naviculaire, cuboïde, trois cunéiformes. Voûte plantaire : arches médiale, latérale et transversale.'),
  (17, 'curieux', 'Les deux pieds réunis comptent 52 os, soit environ un quart des os du corps.'),
  (18, 'sportif', 'Il travaille pendant les abdos crunch quand on relève la tête : gardez le menton rentré pour ne pas le surcharger.'),
  (18, 'etudiant', 'Origines : manubrium sternal et tiers médial de la clavicule. Terminaison : processus mastoïde. Innervation : nerf accessoire (XI).'),
  (18, 'curieux', 'Tournez la tête à droite : c''est le muscle gauche du cou qui se dessine.'),
  (19, 'sportif', 'Haussements d''épaules et tirages pour le haut ; rowing pour les fibres moyennes. Les tensions de la nuque viennent souvent de sa partie haute.'),
  (19, 'etudiant', 'Origines : os occipital, ligament nucal, processus épineux de C7 à T12. Terminaisons : clavicule, acromion, épine de la scapula. Innervation : nerf accessoire (XI).'),
  (19, 'curieux', 'C''est souvent lui qui « se contracte » quand on est stressé : on monte les épaules sans s''en rendre compte.'),
  (20, 'sportif', 'Ils travaillent dans le rowing et les exercices où l''on « serre les omoplates » : utiles pour une bonne posture.'),
  (20, 'etudiant', 'Petit rhomboïde : C7-T1. Grand rhomboïde : T2-T5. Terminaison : bord médial de la scapula. Innervation : nerf dorsal de la scapula.'),
  (20, 'curieux', 'Une posture voûtée devant l''écran les étire en permanence.'),
  (21, 'sportif', 'Tractions et tirage vertical le font travailler : c''est lui qui donne la forme en V du dos.'),
  (21, 'etudiant', 'Origines : processus épineux de T7 à L5, fascia thoraco-lombaire, crête iliaque, dernières côtes. Terminaison : sillon intertuberculaire de l''humérus. Innervation : nerf thoraco-dorsal.'),
  (21, 'curieux', 'Il forme le pli arrière de l''aisselle.'),
  (22, 'sportif', 'Développé militaire et élévations latérales le font travailler. Échauffez-le avant toute séance de poussée.'),
  (22, 'etudiant', 'Origines : tiers latéral de la clavicule, acromion, épine de la scapula. Terminaison : tubérosité deltoïdienne de l''humérus. Innervation : nerf axillaire.'),
  (22, 'curieux', 'Son nom vient de la lettre grecque delta (Δ), à cause de sa forme triangulaire.'),
  (23, 'sportif', 'Pompes, développé couché, écartés : c''est le muscle de la poussée vers l''avant.'),
  (23, 'etudiant', 'Chefs claviculaire, sterno-costal et abdominal. Terminaison : lèvre latérale du sillon intertuberculaire de l''humérus. Innervation : nerfs pectoraux médial et latéral.'),
  (23, 'curieux', 'Il forme le pli avant de l''aisselle.'),
  (24, 'sportif', 'Surnommé le « muscle du boxeur » : il travaille quand on pousse le bras loin vers l''avant.'),
  (24, 'etudiant', 'Origines : faces externes des côtes 1 à 8 (ou 9). Terminaison : bord médial de la scapula. Innervation : nerf thoracique long.'),
  (24, 'curieux', 'Quand il est paralysé, l''omoplate se décolle du dos comme une aile.'),
  (25, 'sportif', 'Respirer « avec le ventre » pendant l''effort utilise mieux le diaphragme et retarde l''essoufflement.'),
  (25, 'etudiant', 'Centre tendineux, piliers droit et gauche. Orifices : veine cave inférieure (T8), œsophage (T10), aorte (T12). Innervation : nerf phrénique (C3-C5).'),
  (25, 'curieux', 'Le hoquet est une contraction brusque et involontaire du diaphragme.'),
  (26, 'sportif', 'Gainage latéral et rotations du buste le renforcent : il stabilise le tronc dans les lancers et les sports de raquette.'),
  (26, 'etudiant', 'Origine : faces externes des côtes 5 à 12. Terminaisons : crête iliaque, ligne blanche, ligament inguinal. Innervation : nerfs intercostaux inférieurs.'),
  (26, 'curieux', 'Pour tourner le buste à droite, c''est l''oblique externe gauche qui travaille.'),
  (27, 'sportif', 'Crunchs et relevés de jambes le font travailler ; le gainage le renforce sans fatiguer le dos.'),
  (27, 'etudiant', 'Origine : symphyse et crête pubiennes. Terminaison : cartilages costaux 5 à 7 et processus xiphoïde. Gaine des droits. Innervation : nerfs intercostaux 7 à 12.'),
  (27, 'curieux', 'Tout le monde a une « tablette de chocolat » : elle est simplement cachée sous la graisse.'),
  (28, 'sportif', 'Sollicité lors des tractions et du curl : échauffez-le avant une séance de tirage.'),
  (28, 'etudiant', 'Chef long : tubercule supra-glénoïdal. Chef court : processus coracoïde. Terminaison : tubérosité radiale. Innervation : nerf musculo-cutané.'),
  (28, 'curieux', 'C''est le muscle « Popeye » que l''on montre en pliant le bras.'),
  (29, 'sportif', 'Le curl marteau (pouce vers le haut) le sollicite davantage que le biceps.'),
  (29, 'etudiant', 'Origine : moitié inférieure de la face antérieure de l''humérus. Terminaison : tubérosité ulnaire. Innervation : nerf musculo-cutané.'),
  (29, 'curieux', 'C''est le principal fléchisseur du coude, même si le biceps est plus visible.'),
  (30, 'sportif', 'Repérez-le à l''arrière du bras : c''est lui qui travaille quand vous poussez (pompes, développé).'),
  (30, 'etudiant', 'Chef long : tubercule infra-glénoïdal. Chefs latéral et médial : face postérieure de l''humérus. Terminaison : olécrane. Innervation : nerf radial.'),
  (30, 'curieux', 'Il représente environ deux tiers du volume du bras.'),
  (31, 'sportif', 'La force de préhension (barre, escalade, tennis) vient d''eux. Le « tennis-elbow » touche le tendon des extenseurs.'),
  (31, 'etudiant', 'Loge antérieure (fléchisseurs, pronateurs) et loge postérieure (extenseurs, supinateur). Épicondyle médial : fléchisseurs ; épicondyle latéral : extenseurs.'),
  (31, 'curieux', 'Fermez et ouvrez la main en touchant votre avant-bras : vous sentez ces muscles bouger, loin des doigts qu''ils commandent.'),
  (32, 'sportif', 'Squat, fentes et montées de marches le font travailler ; il propulse la course en côte et le sprint.'),
  (32, 'etudiant', 'Origines : ilium, sacrum, coccyx, ligament sacro-tubéral. Terminaisons : tubérosité glutéale et tractus ilio-tibial. Innervation : nerf glutéal inférieur.'),
  (32, 'curieux', 'Il nous permet de tenir debout : il est très développé chez l''humain, qui marche sur deux jambes.'),
  (33, 'sportif', 'Squat, presse, course : c''est le moteur de la poussée des jambes. Étirez-le après l''effort.'),
  (33, 'etudiant', 'Droit fémoral (épine iliaque antéro-inférieure), vastes (fémur). Terminaison commune : tubérosité tibiale via le ligament patellaire. Innervation : nerf fémoral.'),
  (33, 'curieux', 'C''est le muscle le plus puissant du corps.'),
  (34, 'sportif', 'Il participe aux mouvements de croisement de jambes et aux changements de direction.'),
  (34, 'etudiant', 'Origine : épine iliaque antéro-supérieure. Terminaison : face médiale du tibia (patte d''oie). Innervation : nerf fémoral.'),
  (34, 'curieux', 'Son ancien nom, « couturier », vient de la position des tailleurs qui cousaient assis en tailleur.'),
  (35, 'sportif', 'Très sollicités au football et en équitation ; la « pubalgie » touche souvent leurs tendons.'),
  (35, 'etudiant', 'Long, court et grand adducteurs, gracile, pectiné. Innervation principale : nerf obturateur.'),
  (35, 'curieux', 'Ce sont eux qui serrent les jambes pour tenir à cheval.'),
  (36, 'sportif', 'Fréquemment blessés au sprint : un bon échauffement et des étirements réguliers les protègent.'),
  (36, 'etudiant', 'Origine commune : tubérosité ischiatique. Biceps fémoral : tête de la fibula. Semi-tendineux et semi-membraneux : tibia. Innervation : nerf sciatique.'),
  (36, 'curieux', 'Penchez-vous pour toucher vos pieds jambes tendues : c''est eux que vous sentez tirer.'),
  (37, 'sportif', 'Il évite de « buter » à la marche et à la course : il retient le pied à chaque pose du talon.'),
  (37, 'etudiant', 'Origine : condyle latéral et face latérale du tibia. Terminaison : cunéiforme médial et base du 1er métatarsien. Innervation : nerf fibulaire profond.'),
  (37, 'curieux', 'Relevez les orteils en marchant sur les talons : vous le sentez se contracter devant le tibia.'),
  (38, 'sportif', 'Montées sur pointes de pieds et sauts le renforcent ; étirez-le jambe tendue après la course.'),
  (38, 'etudiant', 'Chefs médial et latéral : condyles fémoraux. Terminaison : calcanéus par le tendon calcanéen (d''Achille). Innervation : nerf tibial.'),
  (38, 'curieux', 'Le tendon d''Achille est le tendon le plus solide du corps.'),
  (39, 'sportif', 'Il travaille surtout genou plié : montées sur pointes assis, course de fond.'),
  (39, 'etudiant', 'Origines : tête et col de la fibula, ligne du muscle soléaire du tibia. Terminaison : calcanéus. Innervation : nerf tibial. Triceps sural = gastrocnémien + soléaire.'),
  (39, 'curieux', 'Il aide le sang des jambes à remonter vers le cœur : on l''appelle parfois le « deuxième cœur ».'),
  (40, 'sportif', 'Une respiration régulière par le nez réchauffe et humidifie l''air avant qu''il n''arrive dans les bronches.'),
  (40, 'etudiant', 'Trachée : 16 à 20 anneaux cartilagineux. Bifurcation (carène) au niveau de T4-T5. Bronche droite plus verticale que la gauche.'),
  (40, 'curieux', 'Si l''on étalait toutes les branches des bronches, elles formeraient un « arbre » de plus de 20 niveaux de divisions.'),
  (41, 'sportif', 'L''endurance améliore l''utilisation de l''oxygène par les muscles, pas la taille des poumons.'),
  (41, 'etudiant', 'Poumon droit : 3 lobes ; poumon gauche : 2 lobes et lingula. Plèvre : deux feuillets. Surface d''échange alvéolaire : environ 70 à 100 m².'),
  (41, 'curieux', 'Étalée, la surface des alvéoles des deux poumons couvrirait celle d''un grand appartement (70 à 100 m²).'),
  (42, 'sportif', 'À l''entraînement, le cœur devient plus efficace : il bat moins vite au repos pour le même débit.'),
  (42, 'etudiant', 'Oreillettes et ventricules droits et gauches. Valves : tricuspide, pulmonaire, mitrale, aortique. Circulation pulmonaire et circulation systémique.'),
  (42, 'curieux', 'Le cœur n''est pas vraiment à gauche : il est au centre du thorax, seule sa pointe est tournée vers la gauche.'),
  (43, 'sportif', 'Il stocke du glycogène, une réserve de sucre utilisée pendant l''effort.'),
  (43, 'etudiant', 'Lobes droit, gauche, carré et caudé ; 8 segments. Double vascularisation : artère hépatique et veine porte.'),
  (43, 'curieux', 'Le foie est le seul organe capable de repousser après l''ablation d''une partie importante.'),
  (44, 'sportif', 'Évitez un repas copieux juste avant l''effort : couché ou penché, le contenu de l''estomac peut remonter.'),
  (44, 'etudiant', 'Trois portions : cervicale, thoracique, abdominale. Traverse le diaphragme au niveau de T10. Sphincters supérieur et inférieur.'),
  (44, 'curieux', 'Grâce aux contractions de l''œsophage, on peut avaler la tête en bas.'),
  (45, 'sportif', 'Laissez 2 à 3 heures entre un repas complet et un effort intense.'),
  (45, 'etudiant', 'Régions : cardia, fundus, corps, antre, pylore. Sécrétions : acide chlorhydrique, pepsine, mucus.'),
  (45, 'curieux', 'Un mucus protège la paroi de l''estomac de son propre acide.'),
  (46, 'sportif', 'C''est là que les glucides du repas passent dans le sang : ils alimentent ensuite les muscles.'),
  (46, 'etudiant', 'Duodénum (environ 25 cm), jéjunum, iléon. Villosités et microvillosités. Mésentère.'),
  (46, 'curieux', 'Déplié, l''intestin grêle mesurerait plusieurs mètres : il tient dans l''abdomen grâce à ses nombreux replis.'),
  (47, 'sportif', 'Une alimentation riche en fibres et une bonne hydratation facilitent son fonctionnement.'),
  (47, 'etudiant', 'Cæcum et appendice, côlons ascendant, transverse, descendant, sigmoïde, rectum. Valve iléo-cæcale.'),
  (47, 'curieux', 'Le gros intestin abrite à peu près autant de bactéries que le corps compte de cellules humaines.'),
  (48, 'sportif', 'L''insuline aide les muscles à stocker le sucre après l''effort.'),
  (48, 'etudiant', 'Tête, col, corps, queue. Fonction exocrine (suc pancréatique) et endocrine (îlots de Langerhans).'),
  (48, 'curieux', 'Le pancréas est à la fois une glande digestive et une glande hormonale.'),
  (49, 'sportif', 'Le « point de côté » à gauche pendant la course est parfois attribué à la rate, mais sa cause exacte reste discutée.'),
  (49, 'etudiant', 'Pulpe rouge (filtration des hématies) et pulpe blanche (tissu lymphoïde). Rapports : estomac, rein gauche, côlon.'),
  (49, 'curieux', 'On peut vivre sans rate : d''autres organes prennent alors le relais.'),
  (50, 'sportif', 'Buvez régulièrement pendant l''effort : une bonne hydratation facilite le travail des reins.'),
  (50, 'etudiant', 'Cortex, médulla (pyramides), calices, bassinet. Unité fonctionnelle : le néphron. Rein droit plus bas que le gauche (foie).'),
  (50, 'curieux', 'On peut vivre normalement avec un seul rein.'),
  (51, 'sportif', 'Pensez à vider la vessie avant une course : une vessie pleine gêne pendant l''effort.'),
  (51, 'etudiant', 'Trigone vésical : entre les deux orifices urétéraux et le col. Muscle détrusor.'),
  (51, 'curieux', 'L''envie d''uriner apparaît en général quand la vessie contient environ 300 mL.'),
  (52, 'sportif', 'L''apprentissage d''un geste technique passe par le cerveau : la répétition rend le mouvement automatique.'),
  (52, 'etudiant', 'Lobes frontal, pariétal, temporal, occipital, insulaire. Substance grise (cortex, noyaux) et blanche. Aire motrice : gyrus précentral.'),
  (52, 'curieux', 'Le cerveau représente environ 2 % du poids du corps, mais consomme environ 20 % de son énergie.'),
  (53, 'sportif', 'Il est au cœur de la coordination : jonglage, équilibre, gestes techniques précis.'),
  (53, 'etudiant', 'Vermis et deux hémisphères ; noyaux profonds ; pédoncules cérébelleux supérieur, moyen et inférieur.'),
  (53, 'curieux', 'Le cervelet est petit, mais il contient plus de neurones que tout le reste de l''encéphale.'),
  (54, 'sportif', 'Le réflexe qui retire la main d''un objet brûlant passe par la moelle, avant même que le cerveau ne ressente la douleur.'),
  (54, 'etudiant', '31 paires de nerfs spinaux : 8 cervicales, 12 thoraciques, 5 lombaires, 5 sacrées, 1 coccygienne. Elle s''arrête vers L1-L2 (cône médullaire, queue de cheval).'),
  (54, 'curieux', 'La moelle est plus courte que la colonne : en bas, les nerfs forment une « queue de cheval ».'),
  (55, 'sportif', 'Les muscles qu''ils commandent travaillent dans les respirations profondes de l''effort.'),
  (55, 'etudiant', 'Branches antérieures de T1 à T11 (T12 : nerf subcostal). Paquet vasculo-nerveux dans le sillon costal.'),
  (55, 'curieux', 'Une douleur « en ceinture » autour du thorax peut venir d''un de ces nerfs irrité.'),
  (56, 'sportif', 'Une mauvaise position prolongée (guidon de vélo, appui sur le coude) peut comprimer un nerf et donner des fourmillements.'),
  (56, 'etudiant', 'Plexus brachial (C5-T1). Nerfs musculo-cutané, axillaire, médian, radial, ulnaire. Canal carpien : nerf médian.'),
  (56, 'curieux', 'Le « petit juif » du coude est le nerf ulnaire, presque à nu sous la peau.'),
  (57, 'sportif', 'Il commande le quadriceps : sans lui, impossible de tendre le genou.'),
  (57, 'etudiant', 'Plexus lombaire (L2-L4). Passe dans le triangle fémoral, latéral à l''artère fémorale. Branche terminale : nerf saphène.'),
  (57, 'curieux', 'Le nerf saphène, sa branche, descend jusqu''à l''intérieur du pied.'),
  (58, 'sportif', 'Une douleur qui descend dans la jambe (« sciatique ») vient souvent d''une compression de ses racines au bas du dos.'),
  (58, 'etudiant', 'Plexus sacré (L4-S3). Branches terminales : nerf tibial et nerf fibulaire commun.'),
  (58, 'curieux', 'Il peut atteindre l''épaisseur d''un doigt : c''est le nerf le plus gros et le plus long du corps.');

-- Comptes de test (mots de passe hachés avec password_hash)
INSERT INTO utilisateur (id, email, mot_de_passe, role, profil, niveau, duree, theme, date_inscription) VALUES
  (1, 'admin@exemple.fr', '$2y$10$KdLICMsqCHEDkQz1eDm8OeB4T2rbXdhsyeTJKemaKJODzcxR.XQ96', 'admin', 'curieux', 'detaille', NULL, NULL, '2026-12-01 10:00:00'),
  (2, 'ines.martin@exemple.fr', '$2y$10$A82Y2HvexpkzngU8lJjkl.ZGJe/5I7g2IdO745PFdXNzFkEAVykWa', 'visiteur', 'sportif', 'decouverte', 'courte', 'clair', '2026-12-01 10:00:00'),
  (3, 'hugo@exemple.fr', '$2y$10$ak/JHGcgu66MMbnL8eJnIeeObBpRF0Dxyote5fodP5noco4BP.DWW', 'visiteur', 'etudiant', 'detaille', 'moyenne', 'sombre', '2026-12-01 10:00:00');

-- Parcours (officiels : sans auteur) et leurs étapes
INSERT INTO parcours (id, titre, profil_cible, duree, auteur_id, statut, date_creation, date_maj) VALUES
  (1, 'Échauffement du haut du corps', 'sportif', 'courte', NULL, 'officiel', '2026-12-01 10:00:00', '2026-12-01 10:00:00'),
  (2, 'Les os du membre inférieur', 'etudiant', 'moyenne', NULL, 'officiel', '2026-12-01 10:00:00', '2026-12-01 10:00:00'),
  (3, 'Le voyage d''une bouchée', 'curieux', 'courte', NULL, 'officiel', '2026-12-01 10:00:00', '2026-12-01 10:00:00'),
  (4, 'Mon échauffement épaules', 'sportif', 'courte', 2, 'en_attente', '2026-12-01 10:00:00', '2026-12-01 10:00:00');
INSERT INTO etape (parcours_id, structure_id, ordre, commentaire) VALUES
  (1, 23, 1, 'Le grand pectoral pousse le bras vers l''avant : c''est le moteur des pompes et du développé.'),
  (1, 22, 2, 'Le deltoïde enveloppe l''épaule et lève le bras : échauffez-le avant de pousser au-dessus de la tête.'),
  (1, 30, 3, 'Opposé du biceps, il tend le coude. Repérez-le à l''arrière du bras : c''est lui qui travaille quand vous poussez (pompes, développé). Le saviez-vous ? Il compte 3 chefs : long, latéral et médial.'),
  (1, 28, 4, 'Le biceps plie le coude et tourne la paume vers le haut : il travaille dans les tractions et le curl.'),
  (1, 19, 5, 'Le trapèze tient et bouge les omoplates : haussements d''épaules et rowing le réveillent.'),
  (1, 21, 6, 'Le grand dorsal tire le bras vers le bas : c''est lui qui travaille dans les tractions.'),
  (2, 12, 1, 'L''os coxal réunit l''ilium, l''ischium et le pubis ; l''acétabulum reçoit la tête du fémur.'),
  (2, 13, 2, 'Repérez la tête, le col, les grand et petit trochanters, puis les condyles en bas.'),
  (2, 14, 3, 'Os sésamoïde dans le tendon du quadriceps ; le ligament patellaire la relie à la tubérosité tibiale.'),
  (2, 15, 4, 'Plateau tibial en haut, malléole médiale en bas : c''est l''os qui porte le poids.'),
  (2, 16, 5, 'Os latéral et fin ; la malléole latérale descend plus bas que la médiale.'),
  (2, 17, 6, 'Tarse (7 os), métatarse (5) et phalanges (14) : talus et calcanéus portent le poids.'),
  (3, 44, 1, 'Après la gorge, la bouchée descend dans l''œsophage, poussée par des vagues de contractions.'),
  (3, 45, 2, 'L''estomac la brasse pendant plusieurs heures dans un suc très acide.'),
  (3, 43, 3, 'Le foie fournit la bile, qui aide à digérer les graisses.'),
  (3, 46, 4, 'Dans l''intestin grêle, les nutriments passent enfin dans le sang.'),
  (3, 47, 5, 'Le gros intestin récupère l''eau ; ce qui reste forme les selles.'),
  (4, 22, 1, 'Commencer par l''épaule : le deltoïde lève le bras.'),
  (4, 28, 2, 'Il plie le coude pendant les tractions.'),
  (4, 30, 3, 'Son opposé : il tend le bras.');

-- Favoris de test
INSERT INTO favori (utilisateur_id, structure_id, date_ajout) VALUES
  (2, 22, '2026-12-05 18:00:00'),
  (2, 28, '2026-12-05 18:00:00'),
  (2, 30, '2026-12-05 18:00:00'),
  (3, 13, '2026-12-05 18:00:00');

-- Signalements de test
INSERT INTO signalement (utilisateur_id, structure_id, champ, profil, texte_actuel, correction, source, statut, date_creation) VALUES
  (3, 13, 'description_courte', NULL, 'Le fémur est l''os le plus long du corps. Il relie la hanche à la cheville.', 'Le fémur est l''os le plus long du corps. Il relie la hanche au genou.', 'Manuel d''anatomie, chapitre membre inférieur', 'en_attente', '2026-12-08 18:24:00'),
  (3, 28, 'role', NULL, 'Il fléchit le coude et fait tourner l''avant-bras paume vers le haut (supination).', 'Préciser qu''il agit aussi sur l''épaule, par son chef long.', NULL, 'en_attente', '2026-12-08 18:24:00');

COMMIT;

-- ------------------------------------------------------------------
-- FACULTATIF : règles de rattachement aux modèles 3D (si le groupe garde la 3D).
-- Ces colonnes ne sont pas dans le schéma du rendu : décommenter pour les ajouter.
-- ALTER TABLE structure
--   ADD COLUMN motif_3d VARCHAR(400) NULL,
--   ADD COLUMN materiau_3d VARCHAR(40) NULL,
--   ADD COLUMN motif_3d_femme VARCHAR(400) NULL,
--   ADD COLUMN materiau_3d_femme VARCHAR(40) NULL;
-- UPDATE structure SET motif_3d = '^(frontal bone|(left |right )?parietal bone|occipital bone|(left |right )?temporal bone|sphenoid bone|ethmoid|vomer|(left |right )?(maxilla|zygomatic bone|nasal bone|lacrimal bone|palatine bone|inferior nasal concha))$', materiau_3d = NULL WHERE id_svg = 'crane';
-- UPDATE structure SET motif_3d = '^mandible$', materiau_3d = NULL WHERE id_svg = 'mandibule';
-- UPDATE structure SET motif_3d = 'vertebra|^atlas$|^axis$|^sacrum$|^coccyx$|intervertebral disk|nucleus pulposus', materiau_3d = NULL WHERE id_svg = 'colonne-vertebrale';
-- UPDATE structure SET motif_3d = '(rib|costal cartilage)$', materiau_3d = NULL WHERE id_svg = 'cotes';
-- UPDATE structure SET motif_3d = '^(body of sternum|manubrium|sternum)$', materiau_3d = NULL WHERE id_svg = 'sternum';
-- UPDATE structure SET motif_3d = 'clavicle$', materiau_3d = NULL WHERE id_svg = 'clavicule';
-- UPDATE structure SET motif_3d = '^(left |right )scapula$', materiau_3d = NULL WHERE id_svg = 'omoplate';
-- UPDATE structure SET motif_3d = 'humerus$', materiau_3d = NULL WHERE id_svg = 'humerus';
-- UPDATE structure SET motif_3d = '^(left |right )radius$', materiau_3d = NULL WHERE id_svg = 'radius';
-- UPDATE structure SET motif_3d = '^(left |right )ulna$', materiau_3d = NULL WHERE id_svg = 'ulna';
-- UPDATE structure SET motif_3d = 'metacarpal bone|scaphoid|lunate|triquetral|pisiform|trapezium|trapezoid|capitate|hamate|phalanx of (thumb|index finger|middle finger|ring finger|little finger)', materiau_3d = NULL WHERE id_svg = 'main';
-- UPDATE structure SET motif_3d = 'hip bone$|(ilium|ischium|pubis) compact bone', materiau_3d = NULL WHERE id_svg = 'bassin';
-- UPDATE structure SET motif_3d = 'femur( [LR])?$', materiau_3d = NULL WHERE id_svg = 'femur';
-- UPDATE structure SET motif_3d = '^(left |right )patella$|^patella [LR]$', materiau_3d = NULL WHERE id_svg = 'rotule';
-- UPDATE structure SET motif_3d = '^(left |right )tibia$|^tibia [LR]$', materiau_3d = NULL WHERE id_svg = 'tibia';
-- UPDATE structure SET motif_3d = '^(left |right )fibula$|^fibula [LR]$', materiau_3d = NULL WHERE id_svg = 'fibula';
-- UPDATE structure SET motif_3d = 'calcaneus|talus|navicular bone of foot|cuboid bone|cuneiform bone|metatarsal bone|phalanx of (big|second|third|fourth|little) toe|sesamoid bone of foot', materiau_3d = NULL WHERE id_svg = 'pied';
-- UPDATE structure SET motif_3d = 'sternocleidomastoid', materiau_3d = NULL WHERE id_svg = 'sterno-cleido-mastoidien';
-- UPDATE structure SET motif_3d = 'trapezius', materiau_3d = NULL WHERE id_svg = 'trapeze';
-- UPDATE structure SET motif_3d = 'rhomboid', materiau_3d = NULL WHERE id_svg = 'rhomboides';
-- UPDATE structure SET motif_3d = 'deltoid$', materiau_3d = NULL WHERE id_svg = 'deltoide';
-- UPDATE structure SET motif_3d = 'pectoralis major', materiau_3d = NULL WHERE id_svg = 'grand-pectoral';
-- UPDATE structure SET motif_3d = 'serratus anterior', materiau_3d = NULL WHERE id_svg = 'dentele-anterieur';
-- UPDATE structure SET motif_3d = '^diaphragm$', materiau_3d = NULL WHERE id_svg = 'diaphragme';
-- UPDATE structure SET motif_3d = 'external oblique$', materiau_3d = NULL WHERE id_svg = 'obliques';
-- UPDATE structure SET motif_3d = 'biceps brachii', materiau_3d = NULL WHERE id_svg = 'biceps-brachial';
-- UPDATE structure SET motif_3d = '^(left |right )brachialis$', materiau_3d = NULL WHERE id_svg = 'brachial';
-- UPDATE structure SET motif_3d = 'triceps brachii', materiau_3d = NULL WHERE id_svg = 'triceps-brachial';
-- UPDATE structure SET motif_3d = 'flexor carpi|extensor carpi|flexor digitorum (superficialis|profundus)|extensor digitorum$|brachioradialis|palmaris longus|pronator teres|supinator', materiau_3d = NULL WHERE id_svg = 'muscles-avant-bras';
-- UPDATE structure SET motif_3d = 'gluteus maximus', materiau_3d = NULL WHERE id_svg = 'grand-fessier';
-- UPDATE structure SET motif_3d = 'rectus femoris|vastus', materiau_3d = NULL WHERE id_svg = 'quadriceps';
-- UPDATE structure SET motif_3d = 'sartorius', materiau_3d = NULL WHERE id_svg = 'sartorius';
-- UPDATE structure SET motif_3d = 'adductor (longus|brevis|magnus)|gracilis', materiau_3d = NULL WHERE id_svg = 'adducteurs';
-- UPDATE structure SET motif_3d = 'biceps femoris|semitendinosus|semimembranosus', materiau_3d = NULL WHERE id_svg = 'ischio-jambiers';
-- UPDATE structure SET motif_3d = 'tibialis anterior', materiau_3d = NULL WHERE id_svg = 'tibial-anterieur';
-- UPDATE structure SET motif_3d = 'gastrocnemius', materiau_3d = NULL WHERE id_svg = 'gastrocnemien';
-- UPDATE structure SET motif_3d = 'soleus', materiau_3d = NULL WHERE id_svg = 'soleaire';
-- UPDATE structure SET motif_3d = 'trachea|bronch|carina', materiau_3d = NULL, motif_3d_femme = 'trachea|carina|bronchus|bronchi$', materiau_3d_femme = 'bronche' WHERE id_svg = 'trachee';
-- UPDATE structure SET motif_3d = 'lobe of (left |right )lun', materiau_3d = NULL, motif_3d_femme = 'bronchopulmonary seg|^hilum( (upper|middle|lower))?( [LR])?$', materiau_3d_femme = 'poumon' WHERE id_svg = 'poumons';
-- UPDATE structure SET motif_3d = NULL, materiau_3d = 'coeur' WHERE id_svg = 'coeur';
-- UPDATE structure SET motif_3d = 'hepatovenous segment|caudate lobe of liver', materiau_3d = NULL, motif_3d_femme = NULL, materiau_3d_femme = 'foie' WHERE id_svg = 'foie';
-- UPDATE structure SET motif_3d = '^esophagus$', materiau_3d = NULL WHERE id_svg = 'oesophage';
-- UPDATE structure SET motif_3d = '^stomach$', materiau_3d = NULL WHERE id_svg = 'estomac';
-- UPDATE structure SET motif_3d = 'duodenum|jejunum|ileum$', materiau_3d = NULL, motif_3d_femme = 'duoden|jejenum|jejunum|^ileum' WHERE id_svg = 'intestin-grele';
-- UPDATE structure SET motif_3d = 'colon$|^appendix$|^rectum$|ileocecal', materiau_3d = NULL, motif_3d_femme = 'colon$|caecum|appendix|^rectum$|ileocecal' WHERE id_svg = 'gros-intestin';
-- UPDATE structure SET motif_3d = 'parenchyma of pancreas|^pancreas$', materiau_3d = NULL, motif_3d_femme = 'pancreas' WHERE id_svg = 'pancreas';
-- UPDATE structure SET motif_3d = '^spleen$', materiau_3d = NULL, motif_3d_femme = NULL, materiau_3d_femme = 'rate' WHERE id_svg = 'rate';
-- UPDATE structure SET motif_3d = 'kidney$', materiau_3d = NULL, motif_3d_femme = 'kidney|^renal (papilla|pyramid|column|pelvis)|calyx', materiau_3d_femme = 'rein' WHERE id_svg = 'reins';
-- UPDATE structure SET motif_3d = '^urinary bladder$', materiau_3d = NULL, motif_3d_femme = 'urinary bladder|ureteral orifice' WHERE id_svg = 'vessie';
-- UPDATE structure SET motif_3d = 'white matter of telencephalon|thalamu|^midbrain$|^pons$', materiau_3d = 'cerveau' WHERE id_svg = 'encephale';
-- UPDATE structure SET motif_3d = NULL, materiau_3d = 'cervelet', motif_3d_femme = 'cerebell|vermis', materiau_3d_femme = NULL WHERE id_svg = 'cervelet';
-- UPDATE structure SET motif_3d = 'spinal cor|spinal trac|spino\\w* trac|medulla oblongata|cauda equin', materiau_3d = NULL WHERE id_svg = 'moelle-epiniere';
-- UPDATE structure SET motif_3d = '^intercostal nerves$', materiau_3d = NULL WHERE id_svg = 'nerfs-intercostaux';
-- UPDATE structure SET motif_3d = 'median nerve|radial nerve|ulnar nerve|brachial plexus|musculocutaneous|\\baxillary nerve|brachial cutaneous|antebrachial cutaneous', materiau_3d = NULL WHERE id_svg = 'nerfs-membre-superieur';
-- UPDATE structure SET motif_3d = 'femoral nerve|saphenous', materiau_3d = NULL WHERE id_svg = 'nerf-femoral';
-- UPDATE structure SET motif_3d = 'sciatic|tibial nerve|fibular nerve|sural|plantar', materiau_3d = NULL WHERE id_svg = 'nerf-sciatique';
