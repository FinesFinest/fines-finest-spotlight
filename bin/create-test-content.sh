#!/usr/bin/env bash
# Fills the test site with categories, spotlights in every state and pages for shortcode and block.
set -euo pipefail
ROOT="${WP_TEST_ROOT:-/home/user/wp-test}"
WP="php $ROOT/wp-cli.phar --allow-root --path=$ROOT/wp"
IMG="$ROOT/testdata"
TODAY=$($WP eval 'echo wp_date("Y-m-d");')
d() { php -r "echo (new DateTimeImmutable('$TODAY'))->modify('$1 days')->format('Y-m-d');"; }

$WP rewrite structure '/%postname%/' --hard >/dev/null
$WP term create ffspot_category "Xaxx" --slug=xaxx --porcelain >/dev/null || true
$WP term create ffspot_category "Forever" --slug=forever --porcelain >/dev/null || true
$WP term create ffspot_category "Angebote" --slug=angebote --porcelain >/dev/null || true

create() { # title slug status category current from until partner link button order excerpt content image
	local id
	id=$($WP post create --post_type=ffspot_item --post_status="$3" --post_title="$1" --post_name="$2" --post_excerpt="${12}" --post_content="${13}" --menu_order="${11}" --porcelain)
	$WP post meta set "$id" _ffspot_current "$5" >/dev/null
	$WP post meta set "$id" _ffspot_from "$6" >/dev/null
	$WP post meta set "$id" _ffspot_until "$7" >/dev/null
	$WP post meta set "$id" _ffspot_partner "$8" >/dev/null
	$WP post meta set "$id" _ffspot_link "$9" >/dev/null
	$WP post meta set "$id" _ffspot_button "${10}" >/dev/null
	[ -n "$4" ] && $WP post term set "$id" ffspot_category "$4" >/dev/null
	if [ -n "${14}" ]; then $WP media import "$IMG/${14}" --post_id="$id" --featured_image --porcelain >/dev/null; fi
	echo "$1 -> ID $id"
}

create "Body Define Körpercreme" body-define publish xaxx 1 "" "" 1 "https://example.com/shop/body-define?partner=1" "Im Shop ansehen" 1 \
	"Straffende Körpercreme mit Koffein und Rosskastanie. Riecht nach Sommer, zieht schnell ein." \
	"<!-- wp:paragraph --><p>Ich nutze die Creme morgens nach dem Duschen. Sie zieht schnell ein und klebt nicht.</p><!-- /wp:paragraph --><!-- wp:list --><ul><li>200 ml, reicht etwa zwei Monate</li><li>vegan, ohne Mikroplastik</li><li>Hergestellt in Deutschland</li></ul><!-- /wp:list -->" bottle.png
create "Aloe Vera Gel" aloe-vera-gel publish forever 1 "$(d -10)" "$(d +20)" 1 "https://example.com/shop/aloe?partner=1" "" 2 \
	"Das Gel aus dem Blattinneren der Aloe. Für Haut, Haare und nach der Sonne." \
	"<p>Mein Standardprodukt seit Jahren. Kühlt nach dem Sport und beruhigt die Haut nach dem Rasieren.</p>" box.png
create "Winterkurs: Klar durch den Januar" winterkurs publish angebote 1 "$(d -1)" "" 0 "https://example.com/kurs/januar" "Zum Kurs" 3 \
	"Vier Wochen, vier Treffen, ein Plan für die dunkle Zeit. Start am ersten Montag im Januar." \
	"<p>Der Kurs läuft online, jeweils Montag um 19 Uhr. Aufzeichnungen gibt es für alle, die nicht live dabei sein können.</p>" cup.png
create "Frühjahrs-Set" fruehjahrs-set publish xaxx 1 "$(d +7)" "$(d +60)" 1 "https://example.com/shop/set?partner=1" "" 0 \
	"Kommt in einer Woche. Erscheint nirgends, bis es so weit ist." \
	"<p>Geplanter Eintrag.</p>" book.png
create "Sommer-Spray" sommer-spray publish xaxx 0 "" "" 1 "https://example.com/shop/spray?partner=1" "" 0 \
	"War im Sommer im Spotlight. Jetzt im Rückblick, weil der Haken weg ist." \
	"<p>Kühlendes Spray für heiße Tage.</p>" plant.png
create "Herbst-Paket" herbst-paket publish forever 1 "$(d -60)" "$(d -30)" 1 "https://example.com/shop/herbst?partner=1" "" 0 \
	"Lief 30 Tage und ist abgelaufen. Steht automatisch im Rückblick. Ohne Bild, als Test." \
	"<p>Abgelaufener Eintrag.</p>" ""
create "Entwurf, darf nicht erscheinen" entwurf draft "" 1 "" "" 0 "https://example.com/" "" 0 "Entwurf." "<p>Entwurf.</p>" ""

page() { # title slug content
	$WP post create --post_type=page --post_status=publish --post_title="$1" --post_name="$2" --post_content="$3" --porcelain >/dev/null
	echo "page /$2/"
}
page "Spotlight 1" spotlight-1 '<!-- wp:paragraph --><p>Ein aktuelles Spotlight, Bild links, Text rechts.</p><!-- /wp:paragraph --><!-- wp:shortcode -->[fines_finest_spotlight limit="1" archive_url="/spotlight-rueckblick/"]<!-- /wp:shortcode --><!-- wp:paragraph --><p>Text nach dem Bereich.</p><!-- /wp:paragraph -->'
page "Spotlight 2" spotlight-2 '<!-- wp:shortcode -->[fines_finest_spotlight limit="2" intro="Zwei Karten nebeneinander."]<!-- /wp:shortcode -->'
page "Spotlight 3" spotlight-3 '<!-- wp:shortcode -->[fines_finest_spotlight limit="3" title="Drei im Spotlight" intro="Je nach Jahreszeit zeige ich hier, was gerade passt."]<!-- /wp:shortcode -->'
page "Rückblick" spotlight-rueckblick '<!-- wp:shortcode -->[fines_finest_spotlight view="archive" anchor="spotlight-rueckblick"]<!-- /wp:shortcode -->'
page "Leer" spotlight-leer '<!-- wp:paragraph --><p>Vor dem Bereich.</p><!-- /wp:paragraph --><!-- wp:shortcode -->[fines_finest_spotlight category="gibt-es-nicht"]<!-- /wp:shortcode --><!-- wp:paragraph --><p>Nach dem Bereich. Dazwischen darf nichts stehen.</p><!-- /wp:paragraph -->'
page "Kategorie" spotlight-kategorie '<!-- wp:shortcode -->[fines_finest_spotlight category="xaxx" header="no"]<!-- /wp:shortcode -->'
page "Block" spotlight-block '<!-- wp:fines-finest/spotlight {"view":"current","limit":2,"title":"Block-Test","archiveUrl":"/spotlight-rueckblick/"} /--><!-- wp:fines-finest/spotlight {"view":"archive","title":"Block-Rückblick"} /-->'

# Old TL Spotlight entries for the migration test (post type is not registered, like on a site after switching plugins).
for n in 1 2; do
	id=$($WP post create --post_type=tl_spotlight --post_status=publish --post_title="TL Altbestand $n" --post_excerpt="Alter Eintrag $n" --post_content="<p>Alt $n</p>" --porcelain)
	$WP post meta set "$id" _tl_spot_aktuell "$([ $n = 1 ] && echo 1 || echo 0)" >/dev/null
	$WP post meta set "$id" _tl_spot_marke "Xaxx" >/dev/null
	$WP post meta set "$id" _tl_spot_link "https://example.com/alt$n" >/dev/null
	$WP post meta set "$id" _tl_spot_btn "Alt ansehen" >/dev/null
	$WP media import "$IMG/plant.png" --post_id="$id" --featured_image --porcelain >/dev/null
	echo "tl_spotlight -> ID $id"
done

echo "--- cron ---"
$WP cron event list --hook=ffspot_daily_check --fields=hook,next_run_gmt,next_run_relative
echo "--- status check ---"
$WP eval 'foreach ( get_posts( array( "post_type" => "ffspot_item", "post_status" => "any", "posts_per_page" => -1, "orderby" => "menu_order", "order" => "ASC" ) ) as $p ) { printf( "%-36s %-8s %s\n", $p->post_title, $p->post_status, "publish" === $p->post_status ? FFSPOT_Query::status_of_post( $p->ID ) : "-" ); }'
