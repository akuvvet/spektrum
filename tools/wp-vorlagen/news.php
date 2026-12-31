<?php
/**
 * "Auf dem Laufenden": An- und Abmeldung für Einladungen und Informationen per E-Mail.
 * Anmeldung erst nach Bestätigung per Link (Double-Opt-in), Abmeldung ebenfalls per Link.
 * Ohne Plugin und ohne Skripte, damit die strenge Sicherheitsregel (CSP) gelten kann.
 * Die Seite enthält den Platzhalter @NEWS@.
 */

const SPEKTRUM_NEWS_PFAD = '/informationen/aktuell-bleiben/';
const SPEKTRUM_NEWS_INTERESSEN = [
    'dialog'    => 'Dialog / Dialogue',
    'workshops' => 'Workshops, Projekte / Projects',
    'jugend'    => 'Jugend, Ferienangebote / Youth, holiday programmes',
    'nachhilfe' => 'Nachhilfe, Beratung / Tutoring, counselling',
];
const SPEKTRUM_NEWS_EINWILLIGUNG = 'Ja, ich möchte per E-Mail Einladungen und Informationen zu Veranstaltungen und Angeboten des Spektrum Bildungszentrum Solingen e.V. erhalten.';

add_action('init', function () {
    register_post_type('spk_abo', [
        'labels' => ['name' => 'News-Anmeldungen', 'singular_name' => 'News-Anmeldung', 'menu_name' => 'News-Anmeldungen'],
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-email-alt',
        'supports' => ['title'],
        'capability_type' => 'post',
        'capabilities' => ['create_posts' => 'do_not_allow'],
        'map_meta_cap' => true,
    ]);
});

function spektrum_news_siegel(string $aktion, int $id): string
{
    return hash_hmac('sha256', $aktion . '|' . $id . '|' . get_post_meta($id, 'email', true), wp_salt('auth'));
}

function spektrum_news_link(string $aktion, int $id): string
{
    return home_url(SPEKTRUM_NEWS_PFAD) . '?' . http_build_query([$aktion => $id, 't' => spektrum_news_siegel($aktion, $id)]);
}

/** Alle Einträge zu einer E-Mail-Adresse. */
function spektrum_news_finden(string $email): array
{
    return get_posts(['post_type' => 'spk_abo', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
        'meta_key' => 'email', 'meta_value' => $email]);
}

function spektrum_news_aufgabe(string $id): string
{
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    $zeit = time();
    $token = $zeit . '.' . hash_hmac('sha256', ($a + $b) . '|' . $zeit, wp_salt('nonce'));
    return '<p class="feld"><label for="' . $id . '">Sicherheitsfrage / Security question: ' . $a . ' + ' . $b . ' = ? <span class="pflicht">*</span></label>'
        . '<input type="text" id="' . $id . '" name="rechnen" inputmode="numeric" pattern="[0-9]*" maxlength="3" required autocomplete="off">'
        . '<input type="hidden" name="rtoken" value="' . esc_attr($token) . '"></p>';
}

function spektrum_news_kopf_felder(string $aktion): string
{
    return '<input type="hidden" name="action" value="spektrum_news"><input type="hidden" name="schritt" value="' . $aktion . '">';
}

function spektrum_news_formulare(): string
{
    $ziel = esc_url(admin_url('admin-post.php'));
    $falle = '<div class="honigtopf"><label>Dieses Feld bitte frei lassen / Please leave empty<input type="text" name="webseite" tabindex="-1" autocomplete="off"></label></div>';

    $wahl = '';
    foreach (SPEKTRUM_NEWS_INTERESSEN as $k => $titel) {
        $wahl .= '<div class="wahl"><input type="checkbox" id="int-' . $k . '" name="interessen[]" value="' . $k . '"><label for="int-' . $k . '">' . esc_html($titel) . '</label></div>';
    }

    return '<section class="block an" id="anmelden"><h2>Anmelden / Subscribe</h2>'
        . '<p>Wir schicken Ihnen Einladungen und Informationen per E-Mail. Nach dem Absenden erhalten Sie eine E-Mail mit einem Link zur Bestätigung.</p>'
        . '<p lang="en">We will send you invitations and information by e-mail. After submitting you will receive an e-mail with a confirmation link.</p>'
        . '<form class="formular" action="' . $ziel . '" method="post">' . spektrum_news_kopf_felder('anmelden') . $falle
        . '<p class="feld"><label for="news-name">Vor- und Nachname / Full name <span class="pflicht">*</span></label><input type="text" id="news-name" name="name" required maxlength="80" autocomplete="name"></p>'
        . '<p class="feld"><label for="news-email">E-Mail-Adresse / E-mail address <span class="pflicht">*</span></label><input type="email" id="news-email" name="email" required maxlength="120" autocomplete="email"></p>'
        . '<p class="feld"><label for="news-telefon">Telefonnummer / Phone number (freiwillig / optional)</label><input type="tel" id="news-telefon" name="telefon" maxlength="40" autocomplete="tel"></p>'
        . '<fieldset class="feldgruppe"><legend>Das interessiert mich / I am interested in (freiwillig / optional)</legend>' . $wahl . '</fieldset>'
        . '<div class="wahl wahl--pflicht"><input type="checkbox" id="news-ja" name="einwilligung" value="ja" required><label for="news-ja"><strong>' . esc_html(SPEKTRUM_NEWS_EINWILLIGUNG) . '</strong> '
        . 'Der Verein darf dafür meine Angaben aus diesem Formular speichern und nutzen. Die Einwilligung ist freiwillig. Ich kann sie jederzeit widerrufen, zum Beispiel unten auf dieser Seite oder per E-Mail an info@spektrum-ev.de. <span class="pflicht">*</span>'
        . '<br><span lang="en">Yes, I would like to receive invitations and information about events and services of Spektrum Bildungszentrum Solingen e.V. by e-mail. The association may store and use the details from this form for this purpose. My consent is voluntary and I can withdraw it at any time, for example at the bottom of this page or by e-mail to info@spektrum-ev.de.</span></label></div>'
        . '<p class="hinweis">Mehr dazu in unserer <a href="/datenschutz/">Datenschutzerklärung</a>. <span lang="en">See our privacy policy (in German).</span></p>'
        . spektrum_news_aufgabe('news-rechnen')
        . '<p><button class="knopf" type="submit">Anmelden / Subscribe</button></p></form></section>'
        . '<section class="block an" id="abmelden"><h2>Abmelden / Unsubscribe</h2>'
        . '<p>Sie möchten keine E-Mails mehr erhalten? Geben Sie Ihre Adresse ein. Wir schicken Ihnen einen Link, mit dem Sie sich abmelden.</p>'
        . '<p lang="en">No more e-mails? Enter your address and we will send you a link to unsubscribe.</p>'
        . '<form class="formular" action="' . $ziel . '" method="post">' . spektrum_news_kopf_felder('abmelden') . $falle
        . '<p class="feld"><label for="ab-email">E-Mail-Adresse / E-mail address <span class="pflicht">*</span></label><input type="email" id="ab-email" name="email" required maxlength="120" autocomplete="email"></p>'
        . spektrum_news_aufgabe('ab-rechnen')
        . '<p><button class="knopf knopf--leise" type="submit">Abmeldelink anfordern / Request link</button></p></form></section>';
}

function spektrum_news_inhalt(): string
{
    $meldungen = [
        'post'       => 'Fast geschafft: Wir haben Ihnen eine E-Mail geschickt. Bitte klicken Sie auf den Link darin, um die Anmeldung zu bestätigen. / Almost done: we have sent you an e-mail. Please click the link to confirm.',
        'aktiv'      => 'Ihre Anmeldung ist bestätigt. Vielen Dank! / Your subscription is confirmed. Thank you!',
        'ablink'     => 'Wenn diese Adresse bei uns angemeldet ist, haben wir Ihnen jetzt einen Abmeldelink geschickt. / If this address is subscribed, we have sent you a link to unsubscribe.',
        'doppelt'    => 'Diese E-Mail-Adresse ist bereits angemeldet. / This e-mail address is already subscribed.',
        'weg'        => 'Sie sind abgemeldet. Ihre Angaben wurden gelöscht. / You have been unsubscribed. Your details have been deleted.',
        'eingabe'    => 'Bitte füllen Sie alle Pflichtfelder aus und prüfen Sie die E-Mail-Adresse. / Please fill in all required fields and check the e-mail address.',
        'frage'      => 'Die Sicherheitsfrage wurde falsch beantwortet oder ist abgelaufen. Bitte versuchen Sie es noch einmal. / The security question was answered incorrectly or has expired. Please try again.',
        'oft'        => 'Zu viele Versuche. Bitte probieren Sie es später noch einmal. / Too many attempts. Please try again later.',
        'mail'       => 'Die E-Mail konnte nicht versendet werden. Bitte schreiben Sie uns an info@spektrum-ev.de. / The e-mail could not be sent. Please write to info@spektrum-ev.de.',
        'ungueltig'  => 'Dieser Link ist ungültig oder abgelaufen. / This link is invalid or has expired.',
    ];
    $code = sanitize_key($_GET['meldung'] ?? '');
    $html = isset($meldungen[$code])
        ? '<section class="block an"><div class="' . (in_array($code, ['post', 'aktiv', 'ablink', 'weg'], true) ? 'meldung' : 'fehlerbox')
            . '" role="status"><p>' . esc_html($meldungen[$code]) . '</p></div></section>' : '';

    // Aufruf über den Link aus der E-Mail: erst der Knopf ändert etwas, damit Mailprüfprogramme nichts auslösen.
    foreach (['bestaetigen' => 'Anmeldung bestätigen / Confirm', 'abmelden' => 'Jetzt abmelden / Unsubscribe'] as $aktion => $knopf) {
        if (!isset($_GET[$aktion])) {
            continue;
        }
        $id = (int)$_GET[$aktion];
        $t = (string)($_GET['t'] ?? '');
        if (get_post_type($id) !== 'spk_abo' || !hash_equals(spektrum_news_siegel($aktion, $id), $t)) {
            return '<section class="block an"><div class="fehlerbox"><p>' . esc_html($meldungen['ungueltig']) . '</p></div></section>';
        }
        return '<section class="block an"><h2>' . $knopf . '</h2><form class="formular" action="' . esc_url(admin_url('admin-post.php')) . '" method="post">'
            . spektrum_news_kopf_felder('link-' . $aktion)
            . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="t" value="' . esc_attr($t) . '">'
            . '<p>E-Mail: ' . esc_html(get_post_meta($id, 'email', true)) . '</p>'
            . '<p><button class="knopf" type="submit">' . $knopf . '</button></p></form></section>';
    }
    return $html . spektrum_news_formulare();
}

add_filter('the_content', function (string $html): string {
    return str_contains($html, '@NEWS@') ? str_replace('@NEWS@', spektrum_news_inhalt(), $html) : $html;
}, 99);

function spektrum_news_bremse(string $schluessel, int $max): bool
{
    $zeiten = array_values(array_filter((array)get_transient($schluessel), static fn($z) => (int)$z > time() - HOUR_IN_SECONDS));
    if (count($zeiten) >= $max) {
        return false;
    }
    $zeiten[] = time();
    set_transient($schluessel, $zeiten, HOUR_IN_SECONDS);
    return true;
}

function spektrum_news_bestaetigungsmail(int $id): bool
{
    $email = (string)get_post_meta($id, 'email', true);
    $name = get_post_field('post_title', $id);
    return wp_mail($email, 'Bitte bestätigen / Please confirm your subscription',
        "Guten Tag $name,\n\nbitte bestätigen Sie, dass Sie per E-Mail Einladungen und Informationen von uns erhalten möchten:\n"
        . spektrum_news_link('bestaetigen', $id)
        . "\n\nWenn Sie sich nicht angemeldet haben, müssen Sie nichts tun. Die Angaben werden nach 14 Tagen gelöscht."
        . "\n\nPlease use the link above to confirm that you want to receive invitations and information by e-mail. If you did not sign up, you can ignore this e-mail; the details will be deleted after 14 days."
        . "\n\nSpektrum Bildungszentrum Solingen e.V.");
}

function spektrum_news_senden(): void
{
    $weiter = static function (string $code): void {
        wp_safe_redirect(home_url(SPEKTRUM_NEWS_PFAD) . '?meldung=' . $code, 303);
        exit;
    };
    $text = static fn(string $feld, int $max): string => mb_substr(sanitize_text_field(wp_unslash((string)($_POST[$feld] ?? ''))), 0, $max);
    $schritt = sanitize_key($_POST['schritt'] ?? '');

    // Knopf hinter dem Link aus der E-Mail: das Siegel ist hier der Nachweis.
    if ($schritt === 'link-bestaetigen' || $schritt === 'link-abmelden') {
        $aktion = substr($schritt, 5);
        $id = (int)($_POST['id'] ?? 0);
        if (get_post_type($id) !== 'spk_abo' || !hash_equals(spektrum_news_siegel($aktion, $id), (string)($_POST['t'] ?? ''))) {
            $weiter('ungueltig');
        }
        $email = (string)get_post_meta($id, 'email', true);
        $name = get_post_field('post_title', $id);
        if ($aktion === 'abmelden') {
            foreach (spektrum_news_finden($email) as $alt) {
                wp_delete_post($alt, true);
            }
            wp_mail(SPEKTRUM_EMPFAENGER, 'News: Abmeldung', "Abgemeldet und gelöscht: $email\nBitte auch aus eigenen Verteilern entfernen.");
            $weiter('weg');
        }
        if (get_post_meta($id, 'status', true) !== 'aktiv') {
            foreach (spektrum_news_finden($email) as $alt) {
                if ((int)$alt !== $id) {
                    wp_delete_post($alt, true);
                }
            }
            update_post_meta($id, 'status', 'aktiv');
            update_post_meta($id, 'bestaetigt', wp_date('d.m.Y H:i'));
            wp_mail(SPEKTRUM_EMPFAENGER, 'News: neue Anmeldung', "Name: $name\nE-Mail: $email\nTelefon: " . get_post_meta($id, 'telefon', true)
                . "\nInteressen: " . get_post_meta($id, 'interessen', true) . "\n\nListe: " . admin_url('edit.php?post_type=spk_abo'));
        }
        $weiter('aktiv');
    }

    $ok_code = $schritt === 'abmelden' ? 'ablink' : 'post';
    if (trim((string)($_POST['webseite'] ?? '')) !== '') {
        $weiter($ok_code);
    }
    if (!spektrum_rechenfrage_ok((string)($_POST['rechnen'] ?? ''), (string)($_POST['rtoken'] ?? ''), true)) {
        $weiter('frage');
    }
    $email = strtolower($text('email', 120));
    if (!is_email($email)) {
        $weiter('eingabe');
    }
    // Bremse je Besucher, je Adresse und insgesamt, damit niemand fremde Postfächer füllt.
    $ip = 'spk_news_ip_' . substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt()), 0, 32);
    if (!spektrum_news_bremse($ip, 5) || !spektrum_news_bremse('spk_news_m_' . md5($email), 3) || !spektrum_news_bremse('spk_news_alle', 40)) {
        $weiter('oft');
    }

    if ($schritt === 'abmelden') {
        $vorhanden = spektrum_news_finden($email);
        if ($vorhanden) {
            $ok = wp_mail($email, 'Abmeldung / Unsubscribe - Spektrum',
                "Guten Tag,\n\nüber diesen Link melden Sie sich ab:\n" . spektrum_news_link('abmelden', (int)$vorhanden[0])
                . "\n\nPlease use the link above to unsubscribe. If you did not request this, you can ignore this e-mail."
                . "\n\nWenn Sie das nicht angefordert haben, müssen Sie nichts tun.\n\nSpektrum Bildungszentrum Solingen e.V.");
            if (!$ok) {
                $weiter('mail');
            }
        }
        $weiter('ablink');
    }

    $name = $text('name', 80);
    if ($schritt !== 'anmelden' || $name === '' || ($_POST['einwilligung'] ?? '') !== 'ja') {
        $weiter('eingabe');
    }
    // Jede Adresse nur einmal: bestätigt wird abgewiesen, unbestätigt bekommt nur den Link noch einmal.
    $vorhanden = spektrum_news_finden($email);
    foreach ($vorhanden as $alt) {
        if (get_post_meta($alt, 'status', true) === 'aktiv') {
            $weiter('doppelt');
        }
    }
    if ($vorhanden) {
        if (!spektrum_news_bestaetigungsmail((int)$vorhanden[0])) {
            $weiter('mail');
        }
        $weiter('post');
    }
    $gewaehlt = array_intersect_key(SPEKTRUM_NEWS_INTERESSEN, array_flip(array_map('sanitize_key', (array)($_POST['interessen'] ?? []))));
    $id = wp_insert_post(['post_type' => 'spk_abo', 'post_status' => 'private', 'post_title' => $name]);
    if (!$id || is_wp_error($id)) {
        $weiter('mail');
    }
    update_post_meta($id, 'email', $email);
    update_post_meta($id, 'telefon', $text('telefon', 40));
    update_post_meta($id, 'interessen', implode('; ', $gewaehlt));
    update_post_meta($id, 'status', 'offen');
    update_post_meta($id, 'einwilligung', SPEKTRUM_NEWS_EINWILLIGUNG);
    $ok = spektrum_news_bestaetigungsmail($id);
    if (!$ok) {
        wp_delete_post($id, true);
        $weiter('mail');
    }
    $weiter('post');
}
add_action('admin_post_nopriv_spektrum_news', 'spektrum_news_senden');
add_action('admin_post_spektrum_news', 'spektrum_news_senden');

/** Unbestätigte Anmeldungen nach 14 Tagen löschen (läuft mit der täglichen Aufräumaufgabe). */
add_action('spektrum_eintraege_loeschen', function () {
    foreach (get_posts(['post_type' => 'spk_abo', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
        'meta_key' => 'status', 'meta_value' => 'offen', 'date_query' => [['before' => '14 days ago']]]) as $id) {
        wp_delete_post($id, true);
    }
});

/** Verwaltung: Spalten in der Liste. */
add_filter('manage_spk_abo_posts_columns', fn() => ['cb' => '<input type="checkbox">', 'title' => 'Name', 'email' => 'E-Mail',
    'telefon' => 'Telefon', 'interessen' => 'Interessen', 'status' => 'Status', 'date' => 'Datum']);
add_action('manage_spk_abo_posts_custom_column', function (string $spalte, int $id) {
    echo esc_html((string)get_post_meta($id, $spalte, true));
}, 10, 2);

/** Verwaltung: bestätigte Anmeldungen als CSV (mit persönlichem Abmeldelink für Rundmails). */
add_action('manage_posts_extra_tablenav', function (string $wo) {
    if ($wo === 'top' && get_current_screen()?->post_type === 'spk_abo' && current_user_can('manage_options')) {
        echo '<a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=spektrum_news_csv'), 'spektrum_news_csv')) . '">Bestätigte als CSV herunterladen</a>';
    }
});
add_action('admin_post_spektrum_news_csv', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Keine Berechtigung.', 403);
    }
    check_admin_referer('spektrum_news_csv');
    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="news-anmeldungen.csv"');
    $aus = fopen('php://output', 'w');
    fwrite($aus, "\xEF\xBB\xBF");
    // Kein Feld darf in Excel als Formel starten.
    $sicher = static fn(string $w): string => preg_match('~^[=+\-@\t]~', $w) ? "'" . $w : $w;
    fputcsv($aus, ['Name', 'E-Mail', 'Telefon', 'Interessen', 'Bestätigt am', 'Abmeldelink'], ';', '"', '');
    foreach (get_posts(['post_type' => 'spk_abo', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
        'meta_key' => 'status', 'meta_value' => 'aktiv']) as $id) {
        $zeile = [get_post_field('post_title', $id)];
        foreach (['email', 'telefon', 'interessen', 'bestaetigt'] as $k) {
            $zeile[] = (string)get_post_meta($id, $k, true);
        }
        $zeile = array_map($sicher, $zeile);
        $zeile[] = spektrum_news_link('abmelden', $id);
        fputcsv($aus, $zeile, ';', '"', '');
    }
    exit;
});
