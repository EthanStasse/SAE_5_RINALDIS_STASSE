<!--
Titre de la PR : même format que les commits, « type(portee): description (exigence) ».
Avant d'ouvrir : branche à jour avec main (git pull origin main) et tests lancés en local.
Reviewer : l'autre membre du binôme.
-->

## Description

<!-- Ce que fait la PR et pourquoi. Une seule tâche par PR, idéalement moins de 400 lignes modifiées. -->

## Exigences

<!-- Exigences couvertes (EF-A-06, ENF-SEC-07…), ou « aucune ». -->

## Comment tester

<!-- Commandes et manipulations pour vérifier le comportement. -->

- `docker compose exec app ./vendor/bin/pest`

## Vérifications

- [ ] La branche est à jour avec `main`
- [ ] Les tests (Pest), Pint et Larastan passent en local
- [ ] Le nouveau comportement est couvert par des tests
- [ ] Chaque nouveau modèle métier utilise le trait `AppartientAStructure`
- [ ] Aucun secret versionné (`.env`, mot de passe, jeton, `config.toml` de la passerelle)
