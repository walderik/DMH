# Roller och behörigheter i OM

OM är Föreningen Berghems vänners system för att administrera lajv. Det används för föreningens lajvkampanjer och för husen i den lajvby som föreningen äger. En medlem kan få ansvar för ett hus och kallas då husförvaltare.

Beskrivningen kommer från Mats Rappe, 2026-12-28. Ändra här först när en regel ändras, och sedan i koden.

## Rollerna

| Roll | Gäller | Får |
| --- | --- | --- |
| OM-admin | Hela systemet | Allt, överallt. |
| Styrelse | Föreningen | Se allt under `board/`, dela ut behörigheter, utse huvudarrangör och göra utskick i föreningens namn. |
| Hus- och lägeransvarig | Alla hus och lägerplatser | Ändra alla uppgifter om hus och lägerplatser, utse husförvaltare och mejla husförvaltare och de som har bott i husen. |
| Husförvaltare | Sitt eget hus | Skriva husbrevet för sitt hus i deltagardelen. Får inte mejla någon från OM. |
| Huvudarrangör | En kampanj | Allt i kampanjen, och är den som lägger till och tar bort kampanjarrangörer. |
| Kampanjarrangör | Alla lajv i en kampanj | Allt för kampanjens lajv, även släppa intriger och boende, in- och utcheckning och att lägga till lajvarrangörer. |
| Lajvarrangör | Ett enda lajv | Arbeta med lajvet och med kampanjens karaktärer och rekvisita, göra utskick till deltagarna och sköta in- och utcheckning. Får inte släppa intriger eller boende. |
| Deltagare | Sig själv | Anmäla sig, sköta sina karaktärer och grupper och se sina egna uppgifter. |

Hus- och lägeransvarig kallas även husadministratör. Rollen heter "Hus & Läger" i systemet och `AccessControl::HOUSES` i koden. Det är inte samma roll som husförvaltare.

## Regler som alltid gäller

- En kampanj består av ett eller flera lajv.
- En kampanj har högst en huvudarrangör. Huvudarrangören är också kampanjarrangör.
- En lajvarrangör får aldrig göra mer än kampanjarrangörerna och huvudarrangören.
- Bara kampanjarrangörer, huvudarrangören och OM-admin får släppa ett lajv, alltså intrigerna och boendet.
- Bara styrelsen och OM-admin får göra utskick i föreningens namn.
- Karaktärer, grupper och rekvisita hör till kampanjen. En lajvarrangör kommer åt dem i hela kampanjen, även sådant som inte är med på det egna lajvet.
- En spelares karaktär som inte är anmäld till lajvet är med som referens. Arrangörer kan läsa den när de skriver intriger, men inte redigera den eller skriva ut den som karaktärsblad.
- Arrangörer kommer inte åt karaktärer, grupper och rekvisita från andra kampanjer. OM-admin kommer åt allt.
- Husbrevet ges till dem som ska bo i huset på ett lajv eller när byn hyrs ut.
- Alla kampanjarrangörer kan lägga till en lajvarrangör i den kampanj som det är kampanjarrangör för.
- En deltagare ska aldrig kunna göra sig själv till funktionär.
- En person kan ha flera roller. Då gäller summan av dem.

## Vem får skicka vad

| Utskick | Vem |
| --- | --- |
| Släppa och skicka ut alla intriger eller boendet | Kampanjarrangör, huvudarrangör |
| Skicka en deltagares intriger innan de är släppta | Kampanjarrangör, huvudarrangör |
| Skicka en deltagares intriger igen när de är släppta | Alla arrangörer för lajvet |
| Incheckningsinformation, mejl till alla, några eller en deltagare | Alla arrangörer för lajvet |
| Mejl i föreningens namn | Styrelsen |
| Mejl från Hus & Läger till husförvaltare och de som har bott i husen | Hus- och lägeransvarig |

OM-admin får göra alla utskick i tabellen. Mejl från Hus & Läger har "Berghems vänner" som avsändare i inkorgen, eftersom det är officiella mejl från föreningen.

## Funktionärer

En funktionär är en deltagare med extra ansvar på ett lajv. Funktionärstypen avgör vilka extra behörigheter funktionären får. Det finns två:

- **In och utcheckning:** checka in och ut deltagare och se sidorna under `checkin/`.
- **Registrera utlägg:** registrera och följa sina egna utlägg under `official/`.

Så här får någon en funktionärsbehörighet:

1. En kampanjarrangör, huvudarrangören eller OM-admin skapar funktionärstyperna för kampanjen och väljer vilka behörigheter varje typ har.
2. Deltagaren kan önska funktionärstyper i sin anmälan. Det ger ingen behörighet.
3. En arrangör för lajvet markerar deltagaren som funktionär och kan ändra typerna. Även lajvarrangörer får göra det.

Behörigheten gäller bara det lajv där personen är funktionär. Den upphör om funktionären avanmäls eller om en arrangör tar bort markeringen.

Arrangörer för lajvet och OM-admin har in- och utcheckning och utlägg utan att vara funktionärer. Styrelsen, Hus & Läger och husförvaltare har det inte genom de rollerna.

## Var reglerna finns i koden

- `classes/access_control.php` innehåller alla rollregler. Använd funktionerna där i stället för att skriva egna kontroller:
  - `hasAccessLarp`: alla arrangörer för lajvet.
  - `hasAccessCampaign`: kampanjarrangörer och huvudarrangören.
  - `hasAccessOther`: styrelsen, Hus & Läger eller OM-admin.
  - `hasAccessCheckin` och `hasAccessOfficial`: arrangörer och funktionärer med den behörigheten.
  - Alla fem ger också OM-admin tillgång.
- `requireCampaign` stoppar den som inte hör till kampanjen. Använd den när något hämtas med ett id från webbläsaren.
- `requireSameCampaign` stoppar karaktärer, grupper och rekvisita från andra kampanjer. Använd den när något av dem hämtas med ett id från webbläsaren.
- `header.php` i varje mapp kontrollerar vem som kommer in i den delen. Ladda den först i varje ny fil, även i `logic/`.
- `BerghemMailer::maySend` i `includes/berghem_mailer.php` avgör vem som får skicka vad.
- `Person::hasEditRightToHouse` avgör vem som får skriva ett husbrev.
