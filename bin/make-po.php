<?php
/**
 * Builds languages/fines-finest-spotlight-de_DE.po from the .pot and the German texts below.
 * Run: php bin/make-po.php   (then: wp i18n make-mo and make-json, see bin/build-translations.sh)
 */

$pot_file = __DIR__ . '/../fines-finest-spotlight/languages/fines-finest-spotlight.pot';
$po_file  = __DIR__ . '/../fines-finest-spotlight/languages/fines-finest-spotlight-de_DE.po';

// Key: msgid, or "context\x04msgid". Value: string, or array( singular, plural ).
$de = array(
	'Fines Finest Spotlight' => 'Fines Finest Spotlight',
	'https://github.com/FinesFinest/fines-finest-spotlight' => 'https://github.com/FinesFinest/fines-finest-spotlight',
	'Put products, offers or anything else in the spotlight for a while. Mark an entry as current, set an optional date range and show it with a block or shortcode. What is no longer current moves to the review section by itself.' => 'Stell Produkte, Angebote oder anderes für eine Weile ins Spotlight. Setz einen Haken, gib optional einen Zeitraum an und zeig es per Block oder Shortcode. Was nicht mehr aktuell ist, wandert von selbst in den Rückblick.',
	'Fines Finest' => 'Fines Finest',
	'https://fines-finest.com/' => 'https://fines-finest.com/',
	'Spotlight settings' => 'Spotlight-Einstellungen',
	'Currently in the spotlight' => 'Aktuell im Spotlight',
	'Checked: shown among the current spotlights. Unchecked: shown in the review of earlier spotlights.' => 'Mit Haken: erscheint bei den aktuellen Spotlights. Ohne Haken: erscheint im Rückblick.',
	'From' => 'Von',
	'Until' => 'Bis',
	'Optional. With dates the entry goes live on the start date and moves to the review the day after the end date. Dates follow the timezone of your website.' => 'Optional. Mit Datum geht der Eintrag am Starttag live und wandert am Tag nach dem Enddatum in den Rückblick. Die Daten folgen der Zeitzone deiner Website.',
	'Link' => 'Link',
	'Where the button leads: a shop, an offer, a booking page or a post.' => 'Wohin der Button führt: Shop, Angebot, Buchungsseite oder Beitrag.',
	'Button text' => 'Button-Text',
	'Partner link (advertising)' => 'Partnerlink (Werbung)',
	'Adds rel="sponsored" to the link and shows the label from the settings. Leave it unchecked for links to your own pages.' => 'Setzt rel="sponsored" auf den Link und zeigt das Label aus den Einstellungen. Für Links auf deine eigenen Seiten lass den Haken weg.',
	'Order' => 'Reihenfolge',
	'Lower numbers come first. Same number: newest first.' => 'Kleinere Zahl zuerst. Gleiche Zahl: neueste zuerst.',
	'Get the image from a web address' => 'Bild von einer Webadresse holen',
	'Optional. Link to a .jpg, .png or .webp file. On save it is copied into your media library and set as the spotlight image. Reload the page after saving to see the result.' => 'Optional. Link zu einer .jpg-, .png- oder .webp-Datei. Beim Speichern landet sie in deiner Mediathek und wird zum Spotlight-Bild. Lade die Seite danach einmal neu, dann siehst du das Ergebnis.',
	'Current' => 'Aktuell',
	'until %s' => 'bis %s',
	'Scheduled, starts %s' => 'Geplant, startet am %s',
	'Review' => 'Rückblick',
	'ended %s' => 'endete am %s',
	'The end date is before the start date. The entry is saved, but it will never be current this way.' => 'Das Enddatum liegt vor dem Startdatum. Der Eintrag ist gespeichert, wird so aber nie aktuell.',
	'The image was not loaded: your account may not upload files.' => 'Das Bild wurde nicht geladen: Dein Konto darf keine Dateien hochladen.',
	'The image was not loaded: this spotlight already has an image. Remove it first.' => 'Das Bild wurde nicht geladen: Dieses Spotlight hat schon ein Bild. Entferne es zuerst.',
	'The image could not be loaded: %s' => 'Das Bild konnte nicht geladen werden: %s',
	'The image was added to the media library and set as the spotlight image.' => 'Das Bild liegt jetzt in der Mediathek und ist als Spotlight-Bild gesetzt.',
	'Image' => 'Bild',
	'Status' => 'Status',
	'Period' => 'Zeitraum',
	'from %s' => 'ab %s',
	'Spotlight:' => 'Spotlight:',
	'Fines Finest Spotlight is ready. Three steps to your first spotlight:' => 'Fines Finest Spotlight ist bereit. Drei Schritte bis zum ersten Spotlight:',
	'Create an entry under %s. Give it a title, a short text and an image.' => 'Leg unter %s einen Eintrag an. Gib ihm Titel, Kurztext und Bild.',
	'Spotlights → Add new' => 'Spotlights → Neu hinzufügen',
	'Put the "Spotlight" block on a page. Without the block editor use the shortcode [fines_finest_spotlight].' => 'Setz den Block „Spotlight“ auf eine Seite. Ohne Block-Editor nimmst du den Shortcode [fines_finest_spotlight].',
	'Choose colors, texts and how much the plugin styles under %s.' => 'Wähle unter %s Farben, Texte und wie viel das Plugin gestaltet.',
	'Spotlights → Settings' => 'Spotlights → Einstellungen',
	'Got it, do not show again' => 'Verstanden, nicht mehr anzeigen',
	'You are not allowed to do this.' => 'Das darfst du nicht.',
	'Fines Finest Spotlight:' => 'Fines Finest Spotlight:',
	'There is %d entry from TL Spotlight on this website.' => array( 'Auf dieser Website gibt es %d Eintrag von TL Spotlight.', 'Auf dieser Website gibt es %d Einträge von TL Spotlight.' ),
	'You can take them over. IDs and images stay, the "current" flag, link, button text and brand (as category) are carried across. The old shortcodes stop working afterwards, you replace them with the new ones.' => 'Du kannst sie übernehmen. IDs und Bilder bleiben, der Haken „aktuell“, Link, Button-Text und Marke (als Kategorie) kommen mit. Die alten Shortcodes funktionieren danach nicht mehr, du tauschst sie gegen die neuen.',
	'Take over entries' => 'Einträge übernehmen',
	'%d entry taken over.' => array( '%d Eintrag übernommen.', '%d Einträge übernommen.' ),
	'Skipped:' => 'Übersprungen:',
	'Now replace the old shortcodes on your pages:' => 'Tausche jetzt die alten Shortcodes auf deinen Seiten:',
	'Then deactivate and delete TL Spotlight. Check the settings for styling and texts.' => 'Danach TL Spotlight deaktivieren und löschen. Prüf in den Einstellungen Gestaltung und Texte.',
	'ID %1$d (%2$s): the post type could not be changed.' => 'ID %1$d (%2$s): Der Inhaltstyp konnte nicht geändert werden.',
	'ID %1$d: category "%2$s" could not be set (%3$s). The entry itself was taken over.' => 'ID %1$d: Kategorie „%2$s“ konnte nicht gesetzt werden (%3$s). Der Eintrag selbst wurde übernommen.',
	"post type general name\x04Spotlights" => 'Spotlights',
	"post type singular name\x04Spotlight" => 'Spotlight',
	"admin menu\x04Spotlights" => 'Spotlights',
	"add new on admin bar\x04Spotlight" => 'Spotlight',
	'Add new' => 'Neu hinzufügen',
	'Add new spotlight' => 'Neues Spotlight anlegen',
	'New spotlight' => 'Neues Spotlight',
	'Edit spotlight' => 'Spotlight bearbeiten',
	'View spotlight' => 'Spotlight ansehen',
	'All spotlights' => 'Alle Spotlights',
	'Search spotlights' => 'Spotlights durchsuchen',
	'No spotlights yet. Add your first one.' => 'Noch kein Spotlight. Leg dein erstes an.',
	'No spotlights in the trash.' => 'Kein Spotlight im Papierkorb.',
	'Spotlight image' => 'Spotlight-Bild',
	'Set spotlight image' => 'Spotlight-Bild festlegen',
	'Remove spotlight image' => 'Spotlight-Bild entfernen',
	'Use as spotlight image' => 'Als Spotlight-Bild verwenden',
	'Spotlight published.' => 'Spotlight veröffentlicht.',
	'Spotlight updated.' => 'Spotlight aktualisiert.',
	'Entries that can be in the spotlight for a while.' => 'Einträge, die eine Zeit lang im Spotlight stehen können.',
	"taxonomy general name\x04Categories" => 'Kategorien',
	"taxonomy singular name\x04Category" => 'Kategorie',
	'Categories' => 'Kategorien',
	'All categories' => 'Alle Kategorien',
	'Edit category' => 'Kategorie bearbeiten',
	'View category' => 'Kategorie ansehen',
	'Update category' => 'Kategorie aktualisieren',
	'Add new category' => 'Neue Kategorie anlegen',
	'New category name' => 'Name der neuen Kategorie',
	'Search categories' => 'Kategorien durchsuchen',
	'Popular categories' => 'Häufige Kategorien',
	'Separate categories with commas' => 'Kategorien mit Kommas trennen',
	'Add or remove categories' => 'Kategorien hinzufügen oder entfernen',
	'Choose from the most used categories' => 'Aus den häufigsten Kategorien wählen',
	'No categories found.' => 'Keine Kategorien gefunden.',
	'No categories' => 'Keine Kategorien',
	'Categories list' => 'Kategorienliste',
	'Categories list navigation' => 'Navigation der Kategorienliste',
	'Back to categories' => 'Zurück zu den Kategorien',
	'Group spotlights, for example by brand, topic or season. The block and shortcode can filter by category.' => 'Gruppiere Spotlights, zum Beispiel nach Marke, Thema oder Saison. Block und Shortcode können nach Kategorie filtern.',
	"month and year\x04F Y" => 'F Y',
	'Since %s' => 'Im Spotlight seit %s',
	'No earlier spotlights yet. Entries show up here once they are no longer current.' => 'Noch keine früheren Spotlights. Einträge erscheinen hier, sobald sie nicht mehr aktuell sind.',
	'No current spotlights. Entries show up here when they are published, checked as current and inside their date range.' => 'Keine aktuellen Spotlights. Einträge erscheinen hier, wenn sie veröffentlicht sind, den Haken „aktuell“ haben und im Zeitraum liegen.',
	'Category filter: %s.' => 'Kategoriefilter: %s.',
	'On the website this block stays invisible until there is something to show.' => 'Auf der Website bleibt dieser Block unsichtbar, bis es etwas zu zeigen gibt.',
	'Learn more' => 'Mehr erfahren',
	'Details' => 'Details',
	'In the spotlight' => 'Im Spotlight',
	'Earlier spotlights' => 'Frühere Spotlights',
	'See earlier spotlights' => 'Frühere Spotlights ansehen',
	'Settings' => 'Einstellungen',
	'Design' => 'Gestaltung',
	'Default texts' => 'Standardtexte',
	'Links' => 'Links',
	'Deleting the plugin' => 'Plugin löschen',
	'Styling' => 'Gestaltung durch das Plugin',
	'Accent color' => 'Akzentfarbe',
	'Corner radius' => 'Eckenradius',
	'Extra classes for the section' => 'Zusätzliche Klassen für den Bereich',
	'Extra classes for each card' => 'Zusätzliche Klassen für jede Karte',
	'Extra classes for the button' => 'Zusätzliche Klassen für den Button',
	'Heading for current spotlights' => 'Überschrift für aktuelle Spotlights',
	'Intro for current spotlights' => 'Einleitung für aktuelle Spotlights',
	'Heading for earlier spotlights' => 'Überschrift für frühere Spotlights',
	'Intro for earlier spotlights' => 'Einleitung für frühere Spotlights',
	'Text of the details toggle' => 'Text des Aufklapp-Links',
	'Text of the link to earlier spotlights' => 'Text des Links zu früheren Spotlights',
	'Current spotlights shown by default' => 'Anzahl aktueller Spotlights (Standard)',
	'Earlier spotlights shown by default' => 'Anzahl früherer Spotlights (Standard)',
	'New entries are partner links' => 'Neue Einträge sind Partnerlinks',
	'Label on partner link cards' => 'Label auf Karten mit Partnerlink',
	'Open links in a new tab' => 'Links in neuem Tab öffnen',
	'Remove all data' => 'Alle Daten entfernen',
	'Choose how much the plugin styles the output. "Layout only" keeps the grid and spacing and leaves colors and fonts to your theme. "None" loads no stylesheet at all.' => 'Wähle, wie viel das Plugin gestaltet. „Nur Layout“ behält Raster und Abstände, Farben und Schriften kommen vom Theme. „Keine“ lädt gar kein Stylesheet.',
	'These texts apply when the block or shortcode does not set its own. Leave a field empty to use the built-in default.' => 'Diese Texte gelten, wenn Block oder Shortcode keine eigenen setzen. Lass ein Feld leer, dann gilt der eingebaute Standard.',
	'Plugin styling (layout, colors, fonts)' => 'Plugin-Gestaltung (Layout, Farben, Schriften)',
	'Layout only (colors and fonts from the theme)' => 'Nur Layout (Farben und Schriften vom Theme)',
	'None (the theme styles everything)' => 'Keine (das Theme gestaltet alles)',
	'Mark the "partner link" box by default for new entries' => 'Haken „Partnerlink“ bei neuen Einträgen vorbelegen',
	'Open the links of the cards in a new tab' => 'Links der Karten in einem neuen Tab öffnen',
	'Delete all spotlights, categories and settings when the plugin is deleted' => 'Beim Löschen des Plugins alle Spotlights, Kategorien und Einstellungen entfernen',
	'Used for buttons and highlights when plugin styling is on.' => 'Für Buttons und Hervorhebungen, wenn die Plugin-Gestaltung an ist.',
	'Rounded corners of cards and buttons. 0 means square.' => 'Runde Ecken an Karten und Buttons. 0 heißt eckig.',
	'Optional. Your theme classes for the whole section, separated by spaces.' => 'Optional. Deine Theme-Klassen für den ganzen Bereich, durch Leerzeichen getrennt.',
	'Optional. Your theme classes for every card, for example "card".' => 'Optional. Deine Theme-Klassen für jede Karte, zum Beispiel „card“.',
	'Optional. Your theme classes for the button, for example "btn btn-primary".' => 'Optional. Deine Theme-Klassen für den Button, zum Beispiel „btn btn-primary“.',
	'The toggle that opens the full text on a card.' => 'Der Link, der den ganzen Text auf einer Karte aufklappt.',
	'Shown below the current spotlights when the block or shortcode links to an archive page.' => 'Steht unter den aktuellen Spotlights, wenn Block oder Shortcode auf eine Rückblick-Seite verlinken.',
	'Partner links get rel="sponsored" and the label below. You can change this per entry.' => 'Partnerlinks bekommen rel="sponsored" und das Label unten. Pro Eintrag änderbar.',
	'For example "Ad" or "Affiliate link". Leave empty for no label.' => 'Zum Beispiel „Werbung“ oder „Anzeige“. Leer lassen für kein Label.',
	'Only applies when you delete the plugin on the Plugins page. Updates and deactivation never delete anything. Images stay in the media library either way.' => 'Gilt nur, wenn du das Plugin auf der Plugin-Seite löschst. Updates und Deaktivieren löschen nie etwas. Bilder bleiben in jedem Fall in der Mediathek.',
	'Shortcode and block' => 'Shortcode und Block',
	'Add the "Spotlight" block to any page, or use the shortcode. Both show the same output.' => 'Setz den Block „Spotlight“ auf eine beliebige Seite oder nutze den Shortcode. Beide zeigen dasselbe.',
	'shows the current spotlights.' => 'zeigt die aktuellen Spotlights.',
	'shows earlier spotlights.' => 'zeigt frühere Spotlights.',
	'Attribute' => 'Angabe',
	'Values' => 'Werte',
	'Meaning' => 'Bedeutung',
	'Current spotlights or earlier ones. Default: current.' => 'Aktuelle oder frühere Spotlights. Standard: current.',
	'Category slug, several separated by commas' => 'Kategorie-Slug, mehrere mit Komma getrennt',
	'Only entries from these categories.' => 'Nur Einträge aus diesen Kategorien.',
	'Number' => 'Zahl',
	'How many entries at most. Default: the numbers above.' => 'Wie viele Einträge höchstens. Standard: die Zahlen oben.',
	'Text' => 'Text',
	'Own heading and intro for this placement.' => 'Eigene Überschrift und Einleitung für diese Stelle.',
	'Show or hide heading and intro. Default: yes.' => 'Überschrift und Einleitung zeigen oder verbergen. Standard: yes.',
	'URL, text' => 'URL, Text',
	'Link to the page with earlier spotlights. Only shown when there are earlier ones.' => 'Link zur Seite mit früheren Spotlights. Erscheint nur, wenn es frühere gibt.',
	'HTML ID' => 'HTML-ID',
	'ID of the section for links like #spotlight. Default: spotlight or spotlight-archive.' => 'ID des Bereichs für Links wie #spotlight. Standard: spotlight oder spotlight-archive.',
	'Example:' => 'Beispiel:',
	'What to show' => 'Was gezeigt wird',
	'View' => 'Ansicht',
	'Current spotlights' => 'Aktuelle Spotlights',
	'Earlier spotlights (review)' => 'Frühere Spotlights (Rückblick)',
	'Category' => 'Kategorie',
	'Number of entries' => 'Anzahl der Einträge',
	'0 uses the default from the settings.' => '0 nimmt den Standard aus den Einstellungen.',
	'Heading' => 'Überschrift',
	'Show heading and intro' => 'Überschrift und Einleitung zeigen',
	'Default from the settings' => 'Standard aus den Einstellungen',
	'Intro' => 'Einleitung',
	'Link to earlier spotlights' => 'Link zu früheren Spotlights',
	'URL of the page with earlier spotlights' => 'URL der Seite mit früheren Spotlights',
	'Shown below the current entries, but only when there are earlier ones.' => 'Steht unter den aktuellen Einträgen, aber nur, wenn es frühere gibt.',
	'Link text' => 'Linktext',
	'Advanced' => 'Erweitert',
	'HTML ID of the section' => 'HTML-ID des Bereichs',
	'For links like #spotlight. Default: spotlight, or spotlight-archive for the review.' => 'Für Links wie #spotlight. Standard: spotlight, für den Rückblick spotlight-archive.',
	"block title\x04Spotlight" => 'Spotlight',
	"block description\x04Shows your current spotlights, or the earlier ones as a review." => 'Zeigt deine aktuellen Spotlights oder die früheren als Rückblick.',
	"block keyword\x04spotlight" => 'spotlight',
	"block keyword\x04featured" => 'hervorgehoben',
	"block keyword\x04products" => 'produkte',
	"block keyword\x04offers" => 'angebote',
	"block keyword\x04season" => 'saison',
	'Visibility' => 'Sichtbarkeit',
	'Not published' => 'Nicht veröffentlicht',
	'Button' => 'Button',
	'ends today' => 'endet heute',
	'ends tomorrow' => 'endet morgen',
	'ends in %d day' => array( 'endet in %d Tag', 'endet in %d Tagen' ),
	'Change the dates' => 'Zeitraum ändern',
	'Move to the review' => 'In den Rückblick verschieben',
	'Put in the spotlight' => 'Ins Spotlight stellen',
	'"%s" is now in the review of earlier spotlights.' => '„%s“ steht jetzt im Rückblick.',
	'"%s" is now in the spotlight.' => '„%s“ steht jetzt im Spotlight.',
	'"%1$s" is marked as current. It shows up from %2$s, its start date.' => '„%1$s“ ist als aktuell markiert. Es erscheint ab dem %2$s, seinem Startdatum.',
	'"%1$s" is marked as current, but its end date %2$s has passed. It stays in the review until you change the date.' => '„%1$s“ ist als aktuell markiert, aber das Enddatum %2$s ist vorbei. Es bleibt im Rückblick, bis du das Datum änderst.',
	'Spotlight: from %s nothing is current any more.' => 'Spotlight: Ab dem %s ist nichts mehr aktuell.',
	'Spotlight: an entry ends soon.' => 'Spotlight: Ein Eintrag endet bald.',
	'%1$s (%2$s)' => '%1$s (%2$s)',
	'The section with the current spotlights then disappears from your website by itself. Extend the date or add a new spotlight if it should stay.' => 'Der Bereich mit den aktuellen Spotlights verschwindet dann von selbst von deiner Website. Verlängere das Datum oder leg ein neues Spotlight an, wenn er bleiben soll.',
	'Other spotlights stay current, so the section stays on your website.' => 'Andere Spotlights bleiben aktuell, der Bereich bleibt also auf deiner Website.',
	'Add a new spotlight' => 'Neues Spotlight anlegen',
	'Open the spotlights' => 'Spotlights öffnen',
	'Hide this note' => 'Hinweis ausblenden',
	'Here is a spotlight section for earlier spotlights. It is empty right now, so visitors see nothing at this place.' => 'Hier sitzt ein Spotlight-Bereich für den Rückblick. Er ist gerade leer, Besucher*innen sehen an dieser Stelle nichts.',
	'Here is a spotlight section. Nothing is current right now, so visitors see nothing at this place.' => 'Hier sitzt ein Spotlight-Bereich. Gerade ist nichts aktuell, Besucher*innen sehen an dieser Stelle nichts.',
	'Spotlight' => 'Spotlight',
	'Only you see this note because you are logged in.' => 'Diesen Hinweis siehst nur du, weil du angemeldet bist.',
	'Maximum width' => 'Maximale Breite',
	'Space left and right' => 'Abstand links und rechts',
	'Button from the theme' => 'Button vom Theme',
	'How the buttons on the cards behave.' => 'Wie sich die Buttons auf den Karten verhalten.',
	'What happens to your spotlights when you remove the plugin.' => 'Was mit deinen Spotlights passiert, wenn du das Plugin entfernst.',
	'Plugin styling' => 'Plugin gestaltet',
	'Layout, colors and fonts come from the plugin. Works out of the box.' => 'Layout, Farben und Schrift kommen vom Plugin. Funktioniert sofort.',
	'Layout only' => 'Nur Layout',
	'Grid and spacing from the plugin, colors and fonts from your theme.' => 'Raster und Abstände vom Plugin, Farben und Schrift von deinem Theme.',
	'None' => 'Keine',
	'No stylesheet at all. Your theme styles everything.' => 'Gar kein Stylesheet. Dein Theme gestaltet alles.',
	'Let the theme style the buttons' => 'Das Theme gestaltet die Buttons',
	'How wide the content gets at most. 0 means as wide as the place it sits in. Many themes use 1100 to 1200.' => 'So breit wird der Inhalt höchstens. 0 heißt: so breit wie der Platz, in dem er sitzt. Viele Themes nutzen 1100 bis 1200.',
	'Keeps the content away from the screen edge, useful in full-width sections. 0 means no extra space.' => 'Hält den Inhalt vom Bildschirmrand fern, sinnvoll in Bereichen über die volle Breite. 0 heißt: kein zusätzlicher Abstand.',
	'The plugin then leaves color, border and padding of the buttons alone and adds the standard WordPress button class. Use this when the buttons should look like the others on your website.' => 'Das Plugin lässt dann Farbe, Rahmen und Innenabstand der Buttons in Ruhe und setzt die Standard-Button-Klasse von WordPress. Nimm das, wenn die Buttons aussehen sollen wie die anderen auf deiner Website.',
	'Set the look and the texts once. Every spotlight on your website follows them.' => 'Leg Aussehen und Texte einmal fest. Jedes Spotlight auf deiner Website richtet sich danach.',
	'Sections of the settings' => 'Bereiche der Einstellungen',
	'Shortcode builder' => 'Shortcode-Baukasten',
	'In the block editor you simply add the "Spotlight" block. For page builders and the classic editor, put the shortcode together here and paste it into your page.' => 'Im Block-Editor fügst du einfach den Block „Spotlight“ ein. Für Pagebuilder und den klassischen Editor stellst du dir hier den Shortcode zusammen und fügst ihn in deine Seite ein.',
	'How many at most' => 'Wie viele höchstens',
	'Empty: the number from the settings.' => 'Leer: die Zahl aus den Einstellungen.',
	'Own heading' => 'Eigene Überschrift',
	'Own intro' => 'Eigene Einleitung',
	'Link to the page with earlier spotlights' => 'Link zur Seite mit dem Rückblick',
	'Only shown when there are earlier spotlights.' => 'Erscheint nur, wenn es frühere Spotlights gibt.',
	'ID of the section' => 'ID des Bereichs',
	'For links like #spotlight. Empty: spotlight or spotlight-archive.' => 'Für Links wie #spotlight. Leer: spotlight oder spotlight-archive.',
	'Your shortcode' => 'Dein Shortcode',
	'Copy' => 'Kopieren',
	'Copied. Paste it into your page.' => 'Kopiert. Füg ihn in deine Seite ein.',
	'Copying did not work. Mark the text and copy it by hand.' => 'Kopieren hat nicht geklappt. Markier den Text und kopier ihn von Hand.',
	'The builder needs JavaScript. Without it, use [fines_finest_spotlight] for current and [fines_finest_spotlight view="archive"] for earlier spotlights.' => 'Der Baukasten braucht JavaScript. Ohne nimmst du [fines_finest_spotlight] für aktuelle und [fines_finest_spotlight view="archive"] für frühere Spotlights.',
	'Spotlights → Quick add' => 'Spotlights → Schnell anlegen',
	'Quick add' => 'Schnell anlegen',
	'Quick form' => 'Schnellformular',
	'Change spotlight' => 'Spotlight ändern',
	'Everything for one spotlight on one page. Fill in what you have, only the title is required.' => 'Alles für ein Spotlight auf einer Seite. Füll aus, was du hast, Pflicht ist nur der Titel.',
	'What it is about' => 'Worum es geht',
	'Title' => 'Titel',
	'(required)' => '(Pflicht)',
	'Short text' => 'Kurztext',
	'One or two sentences. Always visible on the card.' => 'Ein oder zwei Sätze. Steht immer sichtbar auf der Karte.',
	'More details' => 'Mehr Details',
	'Optional. Visitors open this text with a click on the card. An empty line starts a new paragraph.' => 'Optional. Besucher*innen klappen diesen Text auf der Karte per Klick auf. Eine Leerzeile beginnt einen neuen Absatz.',
	'The longer text of this spotlight was written in the editor with blocks. It stays as it is. Change it in the editor.' => 'Der längere Text dieses Spotlights wurde im Editor mit Blöcken geschrieben. Er bleibt, wie er ist. Ändere ihn im Editor.',
	'Open the editor' => 'Editor öffnen',
	'Choose the spotlight image' => 'Spotlight-Bild wählen',
	'Use this image' => 'Dieses Bild nehmen',
	'Choose or upload an image' => 'Bild wählen oder hochladen',
	'Remove the image' => 'Bild entfernen',
	'Or get the image from a web address' => 'Oder Bild von einer Webadresse holen',
	'Link to a .jpg, .png or .webp file. On save it is copied into your media library. Only used when no image is chosen above.' => 'Link zu einer .jpg-, .png- oder .webp-Datei. Beim Speichern landet sie in deiner Mediathek. Gilt nur, wenn oben kein Bild gewählt ist.',
	'Your account may not upload files. Someone with more rights can add the image.' => 'Dein Konto darf keine Dateien hochladen. Jemand mit mehr Rechten kann das Bild ergänzen.',
	'No category' => 'Keine Kategorie',
	'Save' => 'Speichern',
	'Publish' => 'Veröffentlichen',
	'Take offline (draft)' => 'Offline nehmen (Entwurf)',
	'Save as draft' => 'Als Entwurf speichern',
	'Cancel' => 'Abbrechen',
	'Nothing was saved: the spotlight needs a title.' => 'Nichts gespeichert: Das Spotlight braucht einen Titel.',
	'The spotlight could not be saved: %s' => 'Das Spotlight konnte nicht gespeichert werden: %s',
	'"%s" is saved and waits for review. Your account may not publish.' => '„%s“ ist gespeichert und wartet auf Freigabe. Dein Konto darf nicht veröffentlichen.',
	'"%s" is saved as a draft. It is not on your website yet.' => '„%s“ ist als Entwurf gespeichert. Es steht noch nicht auf deiner Website.',
	'"%s" is saved and in the spotlight.' => '„%s“ ist gespeichert und steht im Spotlight.',
	'"%1$s" is saved. It shows up from %2$s.' => '„%1$s“ ist gespeichert. Es erscheint ab dem %2$s.',
	'"%s" is saved and in the review of earlier spotlights.' => '„%s“ ist gespeichert und steht im Rückblick.',
	'%d spotlight is current.' => array( '%d Spotlight ist aktuell.', '%d Spotlights sind aktuell.' ),
	'From %s nothing is current any more. The section then disappears from your website.' => 'Ab dem %s ist nichts mehr aktuell. Der Bereich verschwindet dann von deiner Website.',
	'Nothing is in the spotlight right now, so the section is hidden on your website.' => 'Gerade ist nichts im Spotlight, der Bereich ist auf deiner Website ausgeblendet.',
);

function po_unquote( $s ) {
	$s = trim( $s );
	return stripcslashes( substr( $s, 1, -1 ) );
}
function po_quote( $s ) {
	return '"' . addcslashes( $s, "\0..\37\"\\" ) . '"';
}

$pot     = file_get_contents( $pot_file );
$entries = preg_split( "/\n\n+/", trim( $pot ) );
$out     = array();
$missing = array();

foreach ( $entries as $index => $entry ) {
	$lines    = explode( "\n", $entry );
	$comments = array();
	$fields   = array();
	$current  = null;
	foreach ( $lines as $line ) {
		if ( '' === $line ) {
			continue;
		}
		if ( '#' === $line[0] ) {
			$comments[] = $line;
			continue;
		}
		if ( preg_match( '/^(msgctxt|msgid_plural|msgid|msgstr(?:\[\d+\])?)\s+(".*")$/', $line, $m ) ) {
			$current            = $m[1];
			$fields[ $current ] = po_unquote( $m[2] );
		} elseif ( '"' === $line[0] && null !== $current ) {
			$fields[ $current ] .= po_unquote( $line );
		}
	}
	if ( ! isset( $fields['msgid'] ) ) {
		continue;
	}

	// Header entry.
	if ( '' === $fields['msgid'] && 0 === $index + count( $out ) ) {
		$header = "msgid \"\"\nmsgstr \"\"\n"
			. "\"Project-Id-Version: Fines Finest Spotlight 2.1.1\\n\"\n"
			. "\"Report-Msgid-Bugs-To: https://fines-finest.com/\\n\"\n"
			. "\"POT-Creation-Date: " . ( preg_match( '/POT-Creation-Date: ([^\\\\]+)/', $pot, $pm ) ? $pm[1] : '' ) . "\\n\"\n"
			. "\"PO-Revision-Date: " . gmdate( 'Y-m-d H:i+0000' ) . "\\n\"\n"
			. "\"Last-Translator: Fines Finest <fine@fines-finest.com>\\n\"\n"
			. "\"Language-Team: Deutsch\\n\"\n"
			. "\"Language: de_DE\\n\"\n"
			. "\"MIME-Version: 1.0\\n\"\n"
			. "\"Content-Type: text/plain; charset=UTF-8\\n\"\n"
			. "\"Content-Transfer-Encoding: 8bit\\n\"\n"
			. "\"Plural-Forms: nplurals=2; plural=(n != 1);\\n\"\n"
			. "\"X-Generator: bin/make-po.php\\n\"\n"
			. "\"X-Domain: fines-finest-spotlight\\n\"\n";
		$out[] = "# German translation of Fines Finest Spotlight.\n# This file is distributed under the GPLv2 or later.\n" . $header;
		continue;
	}

	$key = isset( $fields['msgctxt'] ) ? $fields['msgctxt'] . "\x04" . $fields['msgid'] : $fields['msgid'];
	$tr  = isset( $de[ $key ] ) ? $de[ $key ] : null;
	if ( null === $tr ) {
		$missing[] = $key;
	}

	$block = implode( "\n", $comments ) . ( $comments ? "\n" : '' );
	if ( isset( $fields['msgctxt'] ) ) {
		$block .= 'msgctxt ' . po_quote( $fields['msgctxt'] ) . "\n";
	}
	$block .= 'msgid ' . po_quote( $fields['msgid'] ) . "\n";
	if ( isset( $fields['msgid_plural'] ) ) {
		$block .= 'msgid_plural ' . po_quote( $fields['msgid_plural'] ) . "\n";
		$plural = is_array( $tr ) ? $tr : array( '', '' );
		$block .= 'msgstr[0] ' . po_quote( $plural[0] ) . "\n";
		$block .= 'msgstr[1] ' . po_quote( $plural[1] ) . "\n";
	} else {
		$block .= 'msgstr ' . po_quote( is_string( $tr ) ? $tr : '' ) . "\n";
	}
	$out[] = $block;
}

file_put_contents( $po_file, implode( "\n", $out ) );
echo count( $out ) - 1, " entries written to ", basename( $po_file ), "\n";
if ( $missing ) {
	echo "MISSING translations:\n";
	foreach ( $missing as $m ) {
		echo "  - ", str_replace( "\x04", ' | ', $m ), "\n";
	}
	exit( 1 );
}
$unused = array_diff( array_keys( $de ), array_map( function ( $b ) { return ''; }, array() ) );
