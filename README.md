# SkautIS integrace pro WordPress

[![WordPress Plugin Version](https://img.shields.io/wordpress/plugin/v/skautis-integration?logo=wordpress)](https://wordpress.org/plugins/skautis-integration/)
[![GitHub Actions Workflow Status](https://img.shields.io/github/actions/workflow/status/skaut/skautis-integration/CI.yml?branch=master&logo=github)](https://github.com/skaut/skautis-integration/actions)
[![WordPress Plugin Active Installs](https://img.shields.io/wordpress/plugin/installs/skautis-integration?logo=wordpress)](https://wordpress.org/plugins/skautis-integration/)
[![WordPress Plugin Rating](https://img.shields.io/wordpress/plugin/rating/skautis-integration?logo=wordpress)](https://wordpress.org/plugins/skautis-integration/)
[![GitHub License](https://img.shields.io/github/license/skaut/skautis-integration)](https://github.com/skaut/skautis-integration/blob/master/LICENSE)

![WordPress Plugin Required PHP Version](https://img.shields.io/wordpress/plugin/required-php/skautis-integration?logo=php)
![WordPress Plugin: Tested WP Version](https://img.shields.io/wordpress/plugin/tested/skautis-integration?logo=wordpress)

WordPress plugin pro možnost přihlašování a registrace do WordPressu přes skautIS

Kdo si chcete plugin stáhnout je na https://cs.wordpress.org/plugins/skautis-integration/

Pokud má někdo zájem si ten plugin vyzkoušet - je dostupný na webu https://skautis-testlogin.skauting.cz/ Nyní je celý testovací web napojený na ostrý skautIS. Můžete používat vlastní účty, co ve skautISu máte.

Nápověda k pluginu je na https://napoveda.skaut.cz/skautis/skautis-integration

## Verze 1.2

Aktuální verze 1.2 přináší hlavně opravy a bezpečnost:

- spolehlivější pravidla viditelnosti obsahu (i při více pravidlech na stránce, u pravidel funkcí a operátoru „není v“) a skrytý obsah i v REST API a RSS komentářů,
- bezpečnostní opravy (session cookie, odhlášení, akce ve Správě uživatelů, escapování výstupu),
- opravenou registraci uživatelů a účastníků akcí, přihlášení na multisite a aktivaci pluginu,
- přihlášení přes skautIS v samostatné kartě pod přihlašovacím formulářem,
- kompatibilitu s WordPressem 6.7+ a PHP 8.4.

Požadavky verze 1.2 zůstávají: WordPress 5.0 a PHP 7.4.

## Připravujeme verzi 2.0

Verze 2.0 bude vyžadovat **WordPress 7.0 a PHP 8.3** nebo novější. Přinese viditelnost obsahu v editoru bloků, nové nastavení a Správu uživatelů, bloky Nábor, Mapa oddílů a Jednotka, profilové fotky ze skautISu a další. Pokud váš web běží na starším PHP, požádejte včas svůj hosting o aktualizaci; plugin to v administraci připomíná.
