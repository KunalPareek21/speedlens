<?php
declare(strict_types=1);

namespace SpeedLens\Core;

class Deactivator {
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'speedlens_daily_cleanup' );
		flush_rewrite_rules();
	}
}
