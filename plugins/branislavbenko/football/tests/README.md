# BranislavBenko.Football — testy

Sada testov, ktorá overuje súčasnú funkčnosť futbalového pluginu (modely,
vzťahy, výpočet hodnotenia hráča a AJAX handlery komponentu na zadávanie zápasu).

## Spustenie

Z priečinka pluginu:

```bash
cd plugins/branislavbenko/football
php ../../../vendor/bin/phpunit                 # celá sada
php ../../../vendor/bin/phpunit --testdox       # čitateľný výpis
php ../../../vendor/bin/phpunit tests/unit       # len jedna skupina
```

Testy bežia proti SQLite `:memory:` (nastavené v `phpunit.xml`), takže žiadnu
reálnu databázu nepotrebujú a neovplyvnia.

## Štruktúra

| Súbor | Čo overuje |
|-------|-----------|
| `tests/unit/PlayerRatingTest.php` | Čistá logika výpočtu ratingu (výhra/remíza/prehra, podiel gólov, blowout penalta, modifikátor počtu hráčov, clamping 1–10, `classFor` prahy). Bez DB. |
| `tests/FootballTestCase.php` | Základná trieda pre DB testy. **Zámerne obchádza rozbité `version.yaml` migrácie** (`$autoMigrate = false`) a stavia schému z korektných `create_*` migrácií. |
| `tests/models/SchemaSmokeTest.php` | Že sa schéma vytvorí a základné CRUD funguje. |
| `tests/models/PlayerModelTest.php` | Polia hráča, `stats` (hasOne), slug bug. |
| `tests/models/MatchModelTest.php` | Skóre, cast `match_date` na Carbon, `$fillable` bug. |
| `tests/models/RelationshipsTest.php` | `belongsToMany` s pivotom (čo používa `sync()`), inverzný vzťah, `belongsTo`, unique constraint pivotu, `hasMany`. |
| `tests/components/MatchEntryTest.php` | AJAX handlery `onSaveMatch` / `onAddPlayer` — autorizačný gate aj reálne zapísanie (najbližšie k E2E). |

## ⚠️ „Regression guard" testy — pinujú známe bugy

Niektoré testy **zámerne overujú, že daná funkcia je teraz rozbitá** (aby sada
ostala zelená a zároveň dokumentovala chybu). Po oprave kódu treba assert v nich
otočiť na očakávané správanie. Sú jasne označené v komentári a názve:

- `PlayerModelTest::testCreatingPlayerWithoutSlugCurrentlyFails`
  → Model `Player` nepoužíva `Sluggable` trait, takže `$slugs` je mŕtve a
  `slug` (NOT NULL) sa nevyplní. **Pridanie hráča v produkcii padá.**
- `MatchModelTest::testFillableUsesWrongDateColumnAndBreaksMassAssignment`
  → `MatchModel::$fillable` má `'date'`, no stĺpec je `match_date`.
- `MatchEntryTest::testOnAddPlayerCurrentlyFailsBecauseOfMissingSlug`
- `MatchEntryTest::testOnSaveMatchCurrentlyFailsBecauseOfWrongDateColumn`
  → `onSaveMatch` nastavuje `$match->date` namiesto `$match->match_date`.
  **Uloženie zápasu v produkcii padá.**

Po oprave (Sluggable trait + zjednotenie na `match_date`) tieto štyri testy
prepíš tak, aby overovali úspešné uloženie.

## Poznámka k migráciám

DB testy nebežia cez `version.yaml`, lebo migrácie v1.0.5–v1.0.8 sa na čistej
databáze nedajú spustiť (premenúvajú/pridávajú už existujúce stĺpce). Kým sa
migračná sada neopraví, testy staviajú schému priamo z `create_*` migrácií.
