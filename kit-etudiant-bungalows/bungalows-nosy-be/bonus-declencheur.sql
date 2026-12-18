-- Bonus B : la base se défend elle-même.
--
-- Ces déclencheurs refusent toute réservation CONFIRMEE qui chevauche une autre réservation CONFIRMEE du même
-- bungalow, avec le message CHEVAUCHEMENT. Même un INSERT écrit à la main, ou envoyé par un autre programme,
-- est contrôlé. Condition de chevauchement : arrivée < départ de l'autre ET départ > arrivée de l'autre.
--
-- À exécuter APRÈS schema.sql (et seed.sql). Démonstration : php bonus-declencheur.php

-- À l'insertion d'une réservation confirmée
CREATE TRIGGER interdit_chevauchement_insertion
BEFORE INSERT ON reservation
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
    WHERE EXISTS (
        SELECT 1 FROM reservation
         WHERE id_bungalow = NEW.id_bungalow
           AND statut = 'CONFIRMEE'
           AND arrivee < NEW.depart
           AND depart > NEW.arrivee
    );
END;

-- À la modification : changer les dates ou « ressusciter » une réservation annulée ne doit pas créer de doublon
CREATE TRIGGER interdit_chevauchement_modification
BEFORE UPDATE ON reservation
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
    WHERE EXISTS (
        SELECT 1 FROM reservation
         WHERE id_bungalow = NEW.id_bungalow
           AND statut = 'CONFIRMEE'
           AND id <> NEW.id
           AND arrivee < NEW.depart
           AND depart > NEW.arrivee
    );
END;

-- Démonstration avec deux INSERT directs (Ylang, 20 → 23 mars 2027, libre dans les données de démonstration) :
--
-- INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
-- VALUES (1, 'Premier Client', 'premier@exemple.mg', '2027-03-20', '2027-03-23', 2, 0, 360000, 12000, 108000, '2026-12-18');
--   -> accepté
--
-- INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
-- VALUES (1, 'Second Client', 'second@exemple.mg', '2027-03-22', '2027-03-25', 2, 0, 360000, 12000, 108000, '2026-12-18');
--   -> refusé : CHEVAUCHEMENT
