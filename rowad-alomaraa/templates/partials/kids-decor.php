<?php
/**
 * Modern Storybook SVG Side Decorations & Subtle GPU Animations.
 * Zero extra image HTTP requests; harmonizes with National & International track palettes.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'rowad_decor_sun' ) ) {
	/**
	 * Smiling storybook sun with pulsing golden halo, rotating scalloped rays & gentle eye blink.
	 */
	function rowad_decor_sun( $pos_class = 'is-top-right', $speed = 18 ) {
		ob_start();
		?>
		<div class="rao-decor-item rao-decor-sun <?php echo esc_attr( $pos_class ); ?>" data-parallax-speed="<?php echo (int) $speed; ?>" aria-hidden="true">
			<div class="rao-decor-inner rao-decor-bob">
				<svg viewBox="0 0 150 150" fill="none" xmlns="http://www.w3.org/2000/svg">
					<circle class="rao-sun-halo" cx="75" cy="75" r="56" fill="#FFD452" opacity="0.22"/>
					<g class="rao-sun-rays">
						<polygon points="75,6 83,26 67,26" fill="#F4B942"/>
						<polygon points="75,144 83,124 67,124" fill="#F4B942"/>
						<polygon points="6,75 26,67 26,83" fill="#F4B942"/>
						<polygon points="144,75 124,67 124,83" fill="#F4B942"/>
						<polygon points="26,26 44,36 34,46" fill="#F8CE5E"/>
						<polygon points="124,124 106,114 116,104" fill="#F8CE5E"/>
						<polygon points="124,26 106,36 116,46" fill="#F8CE5E"/>
						<polygon points="26,124 44,114 34,104" fill="#F8CE5E"/>
					</g>
					<circle cx="75" cy="75" r="39" fill="#FFD95E" stroke="#F4A226" stroke-width="3"/>
					<g class="rao-sun-eyes">
						<path d="M56 69C58.5 64.5 64.5 64.5 67 69" stroke="#6B3E11" stroke-width="3" stroke-linecap="round"/>
						<path d="M83 69C85.5 64.5 91.5 64.5 94 69" stroke="#6B3E11" stroke-width="3" stroke-linecap="round"/>
					</g>
					<circle cx="55" cy="78" r="4.5" fill="#FF8E7A" opacity="0.72"/>
					<circle cx="95" cy="78" r="4.5" fill="#FF8E7A" opacity="0.72"/>
					<path d="M62 84C67.5 92 82.5 92 88 84" stroke="#6B3E11" stroke-width="3.2" stroke-linecap="round"/>
				</svg>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'rowad_decor_balloon' ) ) {
	/**
	 * Colorful striped storybook hot-air balloon gently swaying with a tiny cloud puff.
	 */
	function rowad_decor_balloon( $pos_class = 'is-top-left', $speed = -18 ) {
		ob_start();
		?>
		<div class="rao-decor-item rao-decor-balloon <?php echo esc_attr( $pos_class ); ?>" data-parallax-speed="<?php echo (int) $speed; ?>" aria-hidden="true">
			<div class="rao-decor-inner rao-balloon-sway">
				<svg viewBox="0 0 150 175" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M36 92C22 92 14 84 14 74C14 66 20 59 29 58C33 48 44 43 54 47" fill="#FFFFFF" opacity="0.9"/>
					<ellipse cx="75" cy="60" rx="44" ry="48" fill="#FF7B72"/>
					<path d="M75 12C57 12 46 34 46 60C46 84 57 104 75 108C93 104 104 84 104 60C104 34 93 12 75 12Z" fill="#FFD452"/>
					<path d="M75 12C65 12 60 34 60 60C60 84 65 104 75 108C85 104 90 84 90 60C90 34 85 12 75 12Z" fill="#0C7177"/>
					<ellipse cx="75" cy="60" rx="44" ry="48" stroke="#1E3A3D" stroke-width="2.2" opacity="0.22"/>
					<line x1="60" y1="106" x2="64" y2="128" stroke="#8C6239" stroke-width="2.2"/>
					<line x1="90" y1="106" x2="86" y2="128" stroke="#8C6239" stroke-width="2.2"/>
					<rect x="61" y="128" width="28" height="20" rx="5" fill="#D99B52" stroke="#8C6239" stroke-width="2.4"/>
					<line x1="61" y1="135" x2="89" y2="135" stroke="#8C6239" stroke-width="1.8"/>
					<path class="rao-star-twinkle" d="M122 24L124.5 30L130.5 32.5L124.5 35L122 41L119.5 35L113.5 32.5L119.5 30Z" fill="#F4B942"/>
				</svg>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'rowad_decor_plane' ) ) {
	/**
	 * Folded paper airplane gliding smoothly along an animated dashed sky trail.
	 */
	function rowad_decor_plane( $pos_class = 'is-mid-right', $speed = 16 ) {
		ob_start();
		?>
		<div class="rao-decor-item rao-decor-plane <?php echo esc_attr( $pos_class ); ?>" data-parallax-speed="<?php echo (int) $speed; ?>" aria-hidden="true">
			<div class="rao-decor-inner rao-plane-glide">
				<svg viewBox="0 0 175 110" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path class="rao-plane-trail" d="M14 90C46 95 60 64 88 54C102 49 110 58 100 66C90 74 78 64 90 52C102 40 120 35 130 33" stroke="#74256D" stroke-width="2.6" stroke-dasharray="6 6" stroke-linecap="round" opacity="0.52"/>
					<g transform="translate(112 10) rotate(-14)">
						<polygon points="0,24 54,10 18,36" fill="#FFFFFF" stroke="#0C7177" stroke-width="2.4" stroke-linejoin="round"/>
						<polygon points="18,36 54,10 26,48" fill="#D5ECEE" stroke="#0C7177" stroke-width="2.4" stroke-linejoin="round"/>
						<polygon points="18,36 26,48 21,39" fill="#0C7177"/>
					</g>
				</svg>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'rowad_decor_rocket' ) ) {
	/**
	 * Friendly rounded STEM rocket with softly flickering flame & twinkling stars.
	 */
	function rowad_decor_rocket( $pos_class = 'is-top-left', $speed = -16 ) {
		ob_start();
		?>
		<div class="rao-decor-item rao-decor-rocket <?php echo esc_attr( $pos_class ); ?>" data-parallax-speed="<?php echo (int) $speed; ?>" aria-hidden="true">
			<div class="rao-decor-inner rao-decor-bob">
				<svg viewBox="0 0 155 155" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path class="rao-star-twinkle" d="M24 38L26.5 44L32.5 46.5L26.5 49L24 55L21.5 49L15.5 46.5L21.5 44Z" fill="#F4B942"/>
					<path class="rao-star-twinkle rao-star-delay-1" d="M126 98L128.5 104L134.5 106.5L128.5 109L126 115L123.5 109L117.5 106.5L123.5 104Z" fill="#7C3AED" opacity="0.7"/>
					<path class="rao-star-twinkle rao-star-delay-2" d="M122 26L124 30.5L128.5 32.5L124 34.5L122 39L120 34.5L115.5 32.5L120 30.5Z" fill="#0C7177" opacity="0.75"/>
					<g transform="translate(76 76) rotate(32) translate(-76 -76)">
						<path class="rao-rocket-flame" d="M67 110C67 110 75 135 75 135C75 135 83 110 83 110C80 106 70 106 67 110Z" fill="#FF7B54"/>
						<path d="M71 110C71 110 75 124 75 124C75 124 79 110 79 110Z" fill="#FFD452"/>
						<path d="M55 86L44 104L59 100Z" fill="#FF7B72"/>
						<path d="M95 86L106 104L91 100Z" fill="#FF7B72"/>
						<path d="M75 24C58 42 54 68 58 102H92C96 68 92 42 75 24Z" fill="#FFFFFF" stroke="#0C7177" stroke-width="2.8" stroke-linejoin="round"/>
						<path d="M75 24C67 33 63 42 61 48H89C87 42 83 33 75 24Z" fill="#0C7177"/>
						<circle cx="75" cy="70" r="11" fill="#BCE8ED" stroke="#0C7177" stroke-width="2.8"/>
						<circle cx="72" cy="67" r="3" fill="#FFFFFF" opacity="0.85"/>
					</g>
				</svg>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'rowad_decor_book' ) ) {
	/**
	 * Floating open colorful storybook with golden pencil & sparkles.
	 */
	function rowad_decor_book( $pos_class = 'is-bottom-right', $speed = 14 ) {
		ob_start();
		?>
		<div class="rao-decor-item rao-decor-book <?php echo esc_attr( $pos_class ); ?>" data-parallax-speed="<?php echo (int) $speed; ?>" aria-hidden="true">
			<div class="rao-decor-inner rao-decor-bob-slow">
				<svg viewBox="0 0 160 130" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path class="rao-star-twinkle" d="M30 22L32.5 28L38.5 30.5L32.5 33L30 39L27.5 33L21.5 30.5L27.5 28Z" fill="#F4B942"/>
					<path class="rao-star-twinkle rao-star-delay-2" d="M134 26L136 31L141 33L136 35L134 40L132 35L127 33L132 31Z" fill="#0C7177"/>
					<path d="M22 46C42 38 64 42 80 54C96 42 118 38 138 46V102C118 94 96 98 80 108C64 98 42 94 22 102V46Z" fill="#0C7177"/>
					<path d="M28 42C46 36 65 40 80 51V99C65 90 46 86 28 92V42Z" fill="#FFFFFF" stroke="#D7E6E8" stroke-width="2"/>
					<path d="M132 42C114 36 95 40 80 51V99C95 90 114 86 132 92V42Z" fill="#FFFDF5" stroke="#D7E6E8" stroke-width="2"/>
					<line x1="38" y1="56" x2="68" y2="60" stroke="#9BB6B9" stroke-width="2.5" stroke-linecap="round"/>
					<line x1="38" y1="67" x2="68" y2="71" stroke="#9BB6B9" stroke-width="2.5" stroke-linecap="round"/>
					<line x1="92" y1="60" x2="122" y2="56" stroke="#9BB6B9" stroke-width="2.5" stroke-linecap="round"/>
					<line x1="92" y1="71" x2="122" y2="67" stroke="#9BB6B9" stroke-width="2.5" stroke-linecap="round"/>
					<g transform="translate(106 16) rotate(26)">
						<rect x="0" y="0" width="12" height="44" rx="3" fill="#FFD452" stroke="#D97706" stroke-width="2"/>
						<polygon points="0,44 12,44 6,56" fill="#FDE6C4" stroke="#D97706" stroke-width="2" stroke-linejoin="round"/>
						<polygon points="4,52 8,52 6,56" fill="#374151"/>
						<rect x="0" y="-6" width="12" height="8" rx="2" fill="#FF8E8E"/>
					</g>
				</svg>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'rowad_decor_rainbow' ) ) {
	/**
	 * Modern pastel cartoon rainbow arc with fluffy clouds.
	 */
	function rowad_decor_rainbow( $pos_class = 'is-bottom-right', $speed = -14 ) {
		ob_start();
		?>
		<div class="rao-decor-item rao-decor-rainbow <?php echo esc_attr( $pos_class ); ?>" data-parallax-speed="<?php echo (int) $speed; ?>" aria-hidden="true">
			<div class="rao-decor-inner rao-decor-bob-slow">
				<svg viewBox="0 0 165 112" fill="none" xmlns="http://www.w3.org/2000/svg">
					<g transform="rotate(-10 82 66)">
						<path d="M24 78 A58 58 0 0 1 140 78" stroke="#FF7B7B" stroke-width="8" stroke-linecap="round"/>
						<path d="M32 78 A50 50 0 0 1 132 78" stroke="#FFB258" stroke-width="8" stroke-linecap="round"/>
						<path d="M40 78 A42 42 0 0 1 124 78" stroke="#FFD95E" stroke-width="8" stroke-linecap="round"/>
						<path d="M48 78 A34 34 0 0 1 116 78" stroke="#5CC983" stroke-width="8" stroke-linecap="round"/>
						<path d="M56 78 A26 26 0 0 1 108 78" stroke="#56B5F7" stroke-width="8" stroke-linecap="round"/>
						<ellipse cx="29" cy="80" rx="19" ry="11.5" fill="#FFFFFF"/>
						<ellipse cx="43" cy="82" rx="13" ry="9" fill="#FFFFFF"/>
						<ellipse cx="135" cy="80" rx="19" ry="11.5" fill="#FFFFFF"/>
						<ellipse cx="121" cy="82" rx="13" ry="9" fill="#FFFFFF"/>
					</g>
				</svg>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'rowad_decor_cloud' ) ) {
	/**
	 * Soft drifting cartoon cloud with twinkling star.
	 */
	function rowad_decor_cloud( $pos_class = 'is-bottom-left', $speed = 12 ) {
		ob_start();
		?>
		<div class="rao-decor-item rao-decor-cloud <?php echo esc_attr( $pos_class ); ?>" data-parallax-speed="<?php echo (int) $speed; ?>" aria-hidden="true">
			<div class="rao-decor-inner rao-decor-drift">
				<svg viewBox="0 0 150 92" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M35 72H115C129 72 139 62 139 50C139 39 130 30 119 29C115 15 102 6 86 6C73 6 62 13 56 23C52 21 47 20 42 20C27 20 15 31 15 45C15 46 15 48 16 49C10 52 7 58 7 63C7 68 18 72 35 72Z" fill="#FFFFFF" stroke="#D7E6E8" stroke-width="3"/>
					<path class="rao-star-twinkle" d="M126 12L128 17L133 19L128 21L126 26L124 21L119 19L124 17Z" fill="#F4B942"/>
				</svg>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'rowad_decor_meadow_wave' ) ) {
	/**
	 * Crisp full-width rolling green hills with gently swaying wildflowers for the gateway bottom edge.
	 */
	function rowad_decor_meadow_wave() {
		ob_start();
		?>
		<div class="rao-meadow-wave" aria-hidden="true">
			<svg viewBox="0 0 1440 120" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg">
				<path d="M0 72C240 20 480 20 720 66C960 112 1200 100 1440 52V120H0V72Z" fill="#CDE9CF"/>
				<path d="M0 90C280 52 540 106 860 72C1120 44 1300 66 1440 84V120H0V90Z" fill="#A8DCA8"/>
				<g class="rao-flower-sway">
					<line x1="160" y1="88" x2="160" y2="66" stroke="#3B8A4E" stroke-width="3" stroke-linecap="round"/>
					<circle cx="160" cy="63" r="6" fill="#FFFFFF"/>
					<circle cx="160" cy="63" r="2.6" fill="#F4B942"/>
					<line x1="520" y1="96" x2="520" y2="74" stroke="#3B8A4E" stroke-width="3" stroke-linecap="round"/>
					<circle cx="520" cy="71" r="6" fill="#FFD452"/>
					<circle cx="520" cy="71" r="2.5" fill="#EA580C"/>
					<line x1="940" y1="84" x2="940" y2="62" stroke="#3B8A4E" stroke-width="3" stroke-linecap="round"/>
					<circle cx="940" cy="59" r="6" fill="#FFFFFF"/>
					<circle cx="940" cy="59" r="2.6" fill="#74256D"/>
					<line x1="1260" y1="92" x2="1260" y2="70" stroke="#3B8A4E" stroke-width="3" stroke-linecap="round"/>
					<circle cx="1260" cy="67" r="6" fill="#FF8E8E"/>
					<circle cx="1260" cy="67" r="2.5" fill="#FFD452"/>
				</g>
			</svg>
		</div>
		<?php
		return ob_get_clean();
	}
}

if ( ! function_exists( 'rowad_decor_hero_sparkles' ) ) {
	/**
	 * Subtle geometric constellations & twinkling stars overlay for homepage hero slider.
	 */
	function rowad_decor_hero_sparkles() {
		ob_start();
		?>
		<div class="rao-hero-sparkles" aria-hidden="true">
			<svg viewBox="0 0 1200 420" preserveAspectRatio="xMidYMid slice" fill="none" xmlns="http://www.w3.org/2000/svg">
				<circle class="rao-hero-orbit" cx="980" cy="210" r="145" stroke="#FFFFFF" stroke-width="1.4" stroke-dasharray="8 10" opacity="0.22"/>
				<circle cx="980" cy="210" r="95" stroke="#F4B942" stroke-width="1.2" stroke-dasharray="5 8" opacity="0.26"/>
				<path class="rao-star-twinkle" d="M180 78L184 89L195 93L184 97L180 108L176 97L165 93L176 89Z" fill="#FFD452" opacity="0.72"/>
				<path class="rao-star-twinkle rao-star-delay-1" d="M1040 84L1044 94L1054 98L1044 102L1040 112L1036 102L1026 98L1036 94Z" fill="#FFFFFF" opacity="0.72"/>
				<path class="rao-star-twinkle rao-star-delay-2" d="M880 326L883 334L891 337L883 340L880 348L877 340L869 337L877 334Z" fill="#FFD452" opacity="0.65"/>
				<circle cx="290" cy="310" r="5" fill="#FFFFFF" opacity="0.3"/>
				<circle cx="760" cy="70" r="4" fill="#FFD452" opacity="0.45"/>
			</svg>
		</div>
		<?php
		return ob_get_clean();
	}
}
