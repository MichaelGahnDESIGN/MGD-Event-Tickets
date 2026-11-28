<?php
namespace MGD\Messe\Divi;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Options\Element\ElementScriptData;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use ET\Builder\Packages\ModuleUtils\ChildrenUtils;

// Divi-5-Modul "Messe-Liste" (Aufbau nach den offiziellen Beispielen von Elegant Themes)
class MesseListe implements DependencyInterface {

	public function load() {
		add_action(
			'init',
			static function () {
				ModuleRegistration::register_module( MC_DIR . 'divi/messe-liste/', array( 'render_callback' => array( self::class, 'render_callback' ) ) );
			}
		);
	}

	public static function module_classnames( $args ) {
		// keine eigenen Klassen nötig
	}

	public static function module_styles( $args ) {
		$elements = $args['elements'];
		$settings = $args['settings'] ?? array();
		$default  = $args['defaultPrintedStyleAttrs'] ?? array();
		Style::add(
			array(
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => array(
					$elements->style(
						array(
							'attrName'   => 'module',
							'styleProps' => array(
								'defaultPrintedStyleAttrs' => $default['module']['decoration'] ?? array(),
								'disabledOn'               => array( 'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null ),
							),
						)
					),
				),
			)
		);
	}

	public static function module_script_data( $args ) {
		ElementScriptData::set(
			array(
				'id'            => $args['id'] ?? '',
				'selector'      => $args['selector'] ?? '',
				'attrs'         => array_merge( $args['attrs']['module']['decoration'] ?? array(), array( 'link' => $args['attrs']['module']['advanced']['link'] ?? array() ) ),
				'storeInstance' => $args['storeInstance'] ?? null,
			)
		);
	}

	public static function render_callback( $attrs, $content, $block, $elements, $_default_printed_style_attrs = array() ) {
		wp_enqueue_style( 'mc-divi-messe-liste', MC_URL . 'assets/divi/messe-liste.css', array(), (string) filemtime( MC_DIR . 'assets/divi/messe-liste.css' ) ); // Schrift wie vorher im Text Modul
		$children_ids = ChildrenUtils::extract_children_ids( $block );
		$opts         = $attrs['liste']['innerContent']['desktop']['value'] ?? array();
		$fs           = isset( $opts['fontSize'] ) ? sanitize_text_field( (string) $opts['fontSize'] ) : '';
		$fs_ok        = preg_match( '/^\d+(\.\d+)?(px|em|rem|%)$/', $fs );
		$inner_attr   = array( 'class' => 'mgd_messe_liste__inner' );
		if ( $fs_ok ) {
			$inner_attr['style'] = 'font-size:' . $fs;
		}
		$html         = \MC_Divi::liste_html( is_array( $opts ) ? $opts : array() );
		$styles       = $elements->style_components( array( 'attrName' => 'module' ) );
		$parent       = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );

		return Module::render(
			array(
				'orderIndex'          => $block->parsed_block['orderIndex'],
				'storeInstance'       => $block->parsed_block['storeInstance'],
				'id'                  => $block->parsed_block['id'],
				'name'                => $block->block_type->name,
				'moduleCategory'      => $block->block_type->category,
				'attrs'               => $attrs,
				'elements'            => $elements,
				'classnamesFunction'  => array( self::class, 'module_classnames' ),
				'stylesComponent'     => array( self::class, 'module_styles' ),
				'scriptDataComponent' => array( self::class, 'module_script_data' ),
				'parentAttrs'         => $parent->attrs ?? array(),
				'parentId'            => $parent->id ?? '',
				'parentName'          => $parent->blockName ?? '',
				'childrenIds'         => $children_ids,
				'children'            => array(
					$styles,
					HTMLUtility::render(
						array(
							'tag'               => 'div',
							'attributes'        => $inner_attr,
							'childrenSanitizer' => 'et_core_esc_previously',
							'children'          => $html,
						)
					),
					$content,
				),
			)
		);
	}
}
