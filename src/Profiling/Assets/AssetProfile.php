<?php
declare(strict_types=1);

namespace SpeedLens\Profiling\Assets;

class AssetProfile {
	public string $handle            = '';
	public string $src               = '';
	public string $type              = 'script'; // script | style
	public string $plugin            = '';
	public int    $size_bytes        = 0;
	public bool   $is_render_blocking= false;
	public bool   $in_footer         = false;
	public bool   $is_duplicate      = false;
	public bool   $is_google_font    = false;
	public string $library_group     = '';
	public string $media             = 'all';
	public array  $deps              = [];

	public function toArray(): array {
		return [
			'handle'            => $this->handle,
			'src'               => $this->src,
			'type'              => $this->type,
			'plugin'            => $this->plugin,
			'size_bytes'        => $this->size_bytes,
			'is_render_blocking'=> $this->is_render_blocking,
			'in_footer'         => $this->in_footer,
			'is_duplicate'      => $this->is_duplicate,
			'is_google_font'    => $this->is_google_font,
			'library_group'     => $this->library_group,
			'media'             => $this->media,
			'deps'              => $this->deps,
		];
	}
}
