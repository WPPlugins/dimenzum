<?php
/** Odinštalovanie: zmaže nastavenia doplnku. Údaje pri produktoch (_dimenzum_project) nechá, môžu sa hodiť po opätovnej inštalácii. */
if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}
delete_option('dimenzum_settings');
delete_option('dimenzum_connection');
delete_transient('dimenzum_projects');
