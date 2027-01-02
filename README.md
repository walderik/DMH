# Omnes Mundi

Omnes Mundi (OM) är ett webbsystem för att administrera lajv (levande rollspel) för föreningen Berghems vänner. Det täcker hela lajvet: anmälan, karaktärer, intriger, boende, ekonomi, in- och utcheckning och vad som hände efteråt.

En karta över alla komponenter och deras filer finns i [doc/project-components.json](doc/project-components.json). Börja där när du letar efter var något görs.

## Delar

Användaren loggar in från `index.php` i rotmappen. Vilka delar man sedan kan använda beror på vilken roll man har i organisationen.

| Mapp | För | Innehåll |
| --- | --- | --- |
| `participant/` | Alla som är inloggade | Anmälan, karaktärer, grupper, intriger, boende. Gjord för mobiltelefoner. |
| `admin/` | Arrangörer av ett lajv | Deltagare, godkännande, intriger, boende, ekonomi, rapporter |
| `campaign/` | Arrangörer av en kampanj | Lajv i kampanjen, värden i formulär, arrangörer, bokföring |
| `board/` | Föreningens styrelse | Behörigheter, ekonomisk översikt, rapportering till Sensus, medlemskap |
| `houses/` | Hus- och lägeransvariga | Hus, lägerplatser och husförvaltare |
| `checkin/` | Funktionärer och arrangörer | In- och utcheckning |
| `official/` | Funktionärer och arrangörer | Registrera utlägg |
| `site-admin/` | OM-administratörer | Konton, kampanjer, e-post, säkerhetskopiering |

Vad varje roll får göra står i [doc/behorigheter.md](doc/behorigheter.md).

En funktionär är en deltagare med extra ansvar på ett lajv. Typen av funktionär avgör vilka extra behörigheter man får.

## Viktiga begrepp

- **Konto och person (`User`, `Person`):** Ett konto används för att logga in. Det kan ha flera personer, till exempel en familj.
- **Kampanj och lajv (`Campaign`, `LARP`):** En kampanj har flera lajv. De flesta sidor utgår från aktiv person och aktivt lajv, som sparas i sessionen.
- **Karaktär och grupp (`Role`, `Group`):** Karaktärer och grupper hör till kampanjen. `LARP_Role` och `LARP_Group` kopplar dem till ett visst lajv.
- **Anmälan (`Registration`):** En persons anmälan till ett lajv, med avgift, betalning, mat och boendeönskemål. När lajvet är fullt, eller sista anmälningsdag har passerat, hamnar nya anmälningar på reservlistan.
- **Intrig (`Intrigue`):** Har aktörer, som är karaktärer, grupper eller grupperingar (`Subdivision`). Deltagarna ser intrigerna när arrangörerna släpper dem.
- **Valbara funktioner:** Telegram, brev, rykten, alkemi, magi, syner och handel slås på för varje lajv.

Vissa kampanjer har specialfall i koden. Sök efter `is_dmh()`, `is_doh()`, `is_kir()`, `is_me()` och `is_hfs()`.

## Så är koden uppbyggd

Projektet är ren PHP utan ramverk. Varje sida är en egen fil, och URL:en är sökvägen till filen.

- `models/`: ungefär en klass per databastabell. De ärver från `BaseModel`, och tabellnamnet är `regsys_` + klassnamnet med små bokstäver.
- `classes/`: databaskoppling, miljö, behörigheter, inloggning och statistik.
- `includes/`: uppstartskod, e-post och hjälpfunktioner.
- `common/`: sidor och siddelar som flera delar använder.
- `*/logic/`: filer som sparar eller ändrar något och sedan skickar vidare till en annan sida.
- `ajax/` och `javascript/`: små anrop och skripten som gör dem.
- `pdf/` och `*/reports/`: klasser som ritar PDF-dokument, och sidorna som använder dem.
- `lib/`: FPDF.
- `doc/`: komponentkartan och äldre databasanteckningar.

Det här händer när en sida laddas:

1. Sidan laddar `header.php` för sin del.
2. `header.php` laddar `includes/init.php`, som sätter `$current_user`, `$current_person` och `$current_larp`.
3. Delens behörighetsregel tillämpas genom `AccessControl`.
4. Sidan läser och skriver data genom modellerna.

`includes/init.php` betar också av e-postkön och avslutar lajv som är över. Det finns inget cron-jobb.

När du lägger till en modell ska du också lägga till den i `includes/all_includes.php`.

## Sätta upp en utvecklingsmiljö

Det finns en guide steg för steg i `Hur du kan sätta upp egen miljö.txt`. I korthet:

1. Installera XAMPP med PHP 8 eller senare. Tilläggen `pdo_mysql`, `gd`, `zip`, `curl` och `mbstring` används.
2. Klona repot så att filerna ligger direkt i webbroten, till exempel `C:\xampp\htdocs`. Koden bygger sina sökvägar från `DOCUMENT_ROOT`.
3. Kör `composer install`. Mappen `vendor/` finns inte i repot, och siten startar inte utan den.
4. Skapa `.htsettings.ini` i rotmappen med nycklarna `Servername`, `Username`, `Password`, `DBName` och `test`. Sätt `test` till `1` i en testmiljö. Filen ignoreras av Git och får aldrig committas.
5. Importera en kopia av databasen. Det finns inget komplett schema i repot: `.ddl`-filerna i `doc/` täcker bara några få ändringar. `TODO.txt` har tips om hur man importerar stora säkerhetskopior.
6. Skapa mappen `tmp/` i rotmappen. Säkerhetskopior och zip-filer skrivs dit.

Det finns inga automatiska tester.

## Beroenden

Externa paket installeras med Composer och hamnar i `vendor/`. De beskrivs inte här, eftersom de kan bytas ut. Aktuell lista finns i `composer.json`.

Ingår i repot:

- **FPDF** (`lib/fpdf185`): många av PDF-dokumenten, som karaktärsblad, brev och fakturor.

Externa tjänster: Swish (QR-koder för betalning) och Sverok eBas (medlemskontroll).

## Bidra

Bidrag är välkomna! Följ gärna de här riktlinjerna:

1. Forka repot.
2. Skapa en ny gren för din funktion eller buggfix.
3. Committa dina ändringar.
4. Pusha till grenen.
5. Skapa en pull request.

Uppdatera `doc/project-components.json` när du lägger till, flyttar eller tar bort filer, eller när en komponent får ett nytt syfte.

Tack!
