<?php

use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Background;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || die();

abstract class Ultimate_Data_Table_Widget_Base extends \Elementor\Widget_Base {
    public function get_name() {
        return 'ultimate_data_table_el_widget';
    }

    public function get_title() {
        return __('Data Table', 'ultimate-data-table-addon-for-elementor');
    }

    public function get_icon() {
        return 'eicon-table ultimate-badge';
    }

    public function get_categories() {
        return ['ultimate_data_table_category'];
    }

    public function get_keywords() {
        return ['table', 'rs', 'ultimate', 'data'];
    }

    protected function register_controls() {
        $this->register_import_export_section();
        $this->register_header_content_section();
        $this->register_body_content_section();
        $this->register_configuration_section();
        $this->register_integration_section();
        $this->register_global_style_section();
        $this->register_header_style_section();
        $this->register_body_style_section();
        $this->register_section_heading_style_section();
        $this->register_extra_style_sections();
        $this->register_row_column_style_section();
        $this->register_search_style_section();
        $this->register_entries_dropdown_style_section();
        $this->register_pagination_style_section();
        $this->register_info_style_section();
        $this->register_integrated_form_style_section();
    }

    /**
     * Extension point: Pro adds its Image / Icon / Read More Button style sections here,
     * between the Table Body style section and the Row/Column style section.
     */
    protected function register_extra_style_sections() {}

    /**
     * Extension point: Pro adds the .cell-inner flex popover controls here,
     * between body_border_color and body_cells_padding.
     */
    protected function register_body_style_extra_controls() {}

    protected function get_body_cells_padding_label() {
        return esc_html__( 'Cell Padding', 'ultimate-data-table-addon-for-elementor' );
    }

    /**
     * Repeater key used to render the <td> tag's own attributes (colspan/rowspan/class).
     */
    protected function get_body_cell_td_render_key( $index ) {
        return $this->get_repeater_setting_key( 'text', 'table_body', $index );
    }

    /**
     * Repeater key used for add_inline_editing_attributes() on the cell's editable text.
     */
    protected function get_body_cell_editing_key( $index ) {
        return $this->get_body_cell_td_render_key( $index );
    }

    /**
     * Extension point: Pro adds its Column Styles classes to a body cell here.
     *
     * @param string $render_key Render attribute key of the cell's <td>.
     * @param array  $item       The cell's table_body repeater item.
     * @param int    $index      The item's repeater index.
     * @param int    $column     1-based table column the cell starts in, counting
     *                           colspan and cells spanned down from rows above.
     */
    protected function add_body_cell_render_attributes( $render_key, $item, $index, $column ) {}

    /**
     * Extension point: Pro renders image/text/icon/button inside a .cell-inner wrapper here.
     */
    protected function render_body_cell_content( $item, $index ) {
        echo esc_html( $item['text'] );
    }

    protected static function get_row_type( $item, $allowed = [ 'heading', 'header' ] ) {
        if ( empty( $item['row'] ) || 'yes' !== $item['row'] || empty( $item['row_type'] ) ) {
            return '';
        }

        return in_array( $item['row_type'], $allowed, true ) ? $item['row_type'] : '';
    }

    protected function add_row_type_control( $repeater, $is_body ) {
        $options = [
            '' => esc_html__( 'Normal', 'ultimate-data-table-addon-for-elementor' ),
            'heading' => esc_html__( 'Section Heading', 'ultimate-data-table-addon-for-elementor' ),
        ];

        if ( $is_body ) {
            $options['header'] = esc_html__( 'Header Row', 'ultimate-data-table-addon-for-elementor' );
        }

        $repeater->add_control(
            'row_type', [
                'label' => esc_html__( 'Row Type', 'ultimate-data-table-addon-for-elementor' ),
                'type' => Controls_Manager::SELECT,
                'default' => '',
                'options' => $options,
                'condition' => [
                    'row' => 'yes',
                ],
            ]
        );
    }

    /**
     * Groups header cells into rows on the "New Row" switcher, keeping each cell's repeater index.
     */
    protected function get_header_rows( $headers ) {
        $rows = [];
        $current = [];

        foreach ( (array) $headers as $index => $item ) {
            if ( isset( $item['row'] ) && 'yes' === $item['row'] && ! empty( $current ) ) {
                $rows[] = $current;
                $current = [];
            }
            $current[ $index ] = $item;
        }

        if ( ! empty( $current ) ) {
            $rows[] = $current;
        }

        return $rows;
    }

    /**
     * Column count of the table: the first header row spans every column, so sum its colspans.
     */
    protected function get_header_column_count( $header_rows ) {
        if ( empty( $header_rows ) ) {
            return 0;
        }

        $columns_row = $header_rows[0];
        foreach ( $header_rows as $row ) {
            if ( 'heading' !== self::get_row_type( reset( $row ), [ 'heading' ] ) ) {
                $columns_row = $row;
                break;
            }
        }

        $count = 0;
        foreach ( $columns_row as $item ) {
            $count += ( ! empty( $item['colspan'] ) && 'yes' === $item['colspan'] ) ? max( 1, intval( $item['colspannumber'] ) ) : 1;
        }

        return $count;
    }

    protected function render_header() {
        $settings    = $this->get_settings_for_display();
        $header_rows = $this->get_header_rows( isset( $settings['table_header'] ) ? $settings['table_header'] : [] );

        $header_row_count = count( $header_rows );
        $column_count     = $this->get_header_column_count( $header_rows );

        foreach ( $header_rows as $row_index => $row ) {
            $is_heading = 'heading' === self::get_row_type( reset( $row ), [ 'heading' ] );

            echo $is_heading ? '<tr class="udt-row-heading">' : '<tr>';

            foreach ( $row as $index => $headeritem ) {
                $repeater_setting_key = $this->get_repeater_setting_key( 'text', 'table_header', $index );
                $this->add_inline_editing_attributes( $repeater_setting_key );

                if ( ! empty( $headeritem['colspan'] ) && 'yes' === $headeritem['colspan'] && ! empty( $headeritem['colspannumber'] ) ) {
                    $this->add_render_attribute( $repeater_setting_key, 'colspan', intval( $headeritem['colspannumber'] ) );
                } elseif ( $is_heading && 1 === count( $row ) && $column_count > 1 ) {
                    $this->add_render_attribute( $repeater_setting_key, 'colspan', $column_count );
                }

                // A rowspan reaching past the last header row crashes DataTables, so cap it.
                $rowspan = ( ! empty( $headeritem['rowspan'] ) && 'yes' === $headeritem['rowspan'] ) ? min( intval( $headeritem['rowspannumber'] ), $header_row_count - $row_index ) : 1;
                if ( $rowspan > 1 ) {
                    $this->add_render_attribute( $repeater_setting_key, 'rowspan', $rowspan );
                }

                $this->add_render_attribute(
                    $repeater_setting_key,
                    'class',
                    [
                        'elementor-inline-editing',
                        'elementor-repeater-item-' . $headeritem['_id'],
                    ]
                );
                ?>
                <th <?php $this->print_render_attribute_string( $repeater_setting_key ); ?>><?php echo esc_html( $headeritem['text'] ); ?></th>
                <?php
            }

            echo '</tr>';
        }

        return $this->get_header_column_count( $header_rows );
    }

    /**
     * Underscore template for the <thead> rows. Defines header_count for the body template that follows.
     */
    protected function header_content_template() {
        ?>
        <#
        var header_rows = [];
        var header_current = [];
        _.each( settings.table_header, function( headeritem, index ) {
            if ( 'yes' === headeritem.row && header_current.length ) {
                header_rows.push( header_current );
                header_current = [];
            }
            header_current.push( { item: headeritem, index: index } );
        } );
        if ( header_current.length ) {
            header_rows.push( header_current );
        }

        var udt_row_type = function( item, allowed ) {
            return ( item && 'yes' === item.row && item.row_type && -1 !== allowed.indexOf( item.row_type ) ) ? item.row_type : '';
        };

        var header_columns_row = header_rows[0] || [];
        for ( var h = 0; h < header_rows.length; h++ ) {
            if ( 'heading' !== udt_row_type( header_rows[ h ][0].item, [ 'heading' ] ) ) {
                header_columns_row = header_rows[ h ];
                break;
            }
        }

        var header_count = 0;
        _.each( header_columns_row, function( cell ) {
            header_count += ( 'yes' === cell.item.colspan ) ? Math.max( 1, parseInt( cell.item.colspannumber, 10 ) || 1 ) : 1;
        } );

        _.each( header_rows, function( row, row_index ) {
            var header_is_heading = 'heading' === udt_row_type( row[0].item, [ 'heading' ] ); #>
            <tr{{{ header_is_heading ? ' class="udt-row-heading"' : '' }}}>
            <# _.each( row, function( cell ) {
                var headeritem = cell.item;
                var headerKey = view.getRepeaterSettingKey( 'text', 'table_header', cell.index );
                view.addInlineEditingAttributes( headerKey );

                if ( 'yes' === headeritem.colspan && headeritem.colspannumber ) {
                    view.addRenderAttribute( headerKey, 'colspan', parseInt( headeritem.colspannumber, 10 ) );
                } else if ( header_is_heading && 1 === row.length && header_count > 1 ) {
                    view.addRenderAttribute( headerKey, 'colspan', header_count );
                }

                // A rowspan reaching past the last header row crashes DataTables, so cap it.
                var rowspan = ( 'yes' === headeritem.rowspan ) ? Math.min( parseInt( headeritem.rowspannumber, 10 ) || 1, header_rows.length - row_index ) : 1;
                if ( rowspan > 1 ) {
                    view.addRenderAttribute( headerKey, 'rowspan', rowspan );
                }

                view.addRenderAttribute( headerKey, 'class', [
                    'elementor-inline-editing',
                    'elementor-repeater-item-' + headeritem._id
                ] );
            #>
                <th {{{ view.getRenderAttributeString( headerKey ) }}}>{{{ headeritem.text }}}</th>
            <# } ); #>
            </tr>
        <# } ); #>
        <?php
    }

    /**
     * Import/Export section. HTML import/export is built in; Pro adds its CSV and Excel
     * controls through register_import_export_extra_controls().
     */
    protected function register_import_export_section() {
        $this->start_controls_section(
            'content_csv_import',
            [
                'label' => esc_html__('Import/Export', 'ultimate-data-table-addon-for-elementor'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->register_import_export_extra_controls();

        $this->add_control(
            'html_import_export_heading',
            [
                'label' => esc_html__('HTML', 'ultimate-data-table-addon-for-elementor'),
                'type' => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->start_controls_tabs('html_import_export_tabs');

        $this->start_controls_tab(
            'html_import_tab',
            [
                'label' => esc_html__('HTML Import', 'ultimate-data-table-addon-for-elementor'),
            ]
        );
        // Handled by widget/js/html-import.js — the textarea is not saved with the widget.
        $this->add_control(
            'html_import_source',
            [
                'type' => Controls_Manager::RAW_HTML,
                'raw' => '<textarea class="udt-html-io-code" rows="8" spellcheck="false" placeholder="' . esc_attr__('Paste <table> HTML here, or load a file below.', 'ultimate-data-table-addon-for-elementor') . '"></textarea>
                    <label class="udt-html-io-file">
                        <input type="file" accept=".html,.htm,text/html" />
                    </label>',
                'content_classes' => 'udt-html-io',
            ]
        );
        $this->add_control(
            'html_import_notice',
            [
                'type' => Controls_Manager::RAW_HTML,
                'raw' => esc_html__('Header from <thead>, or the first row. Replaces the current table.', 'ultimate-data-table-addon-for-elementor'),
                'content_classes' => 'elementor-descriptor',
            ]
        );
        $this->add_control(
            'html_import_btn',
            [
                'type' => Controls_Manager::BUTTON,
                'label' => esc_html__('Import', 'ultimate-data-table-addon-for-elementor'),
                'text' => esc_html__('Import HTML', 'ultimate-data-table-addon-for-elementor'),
                'event' => 'udt:html:import',
            ]
        );
        $this->end_controls_tab();

        $this->start_controls_tab(
            'html_export_tab',
            [
                'label' => esc_html__('HTML Export', 'ultimate-data-table-addon-for-elementor'),
            ]
        );
        $this->add_control(
            'html_export_notice',
            [
                'type' => Controls_Manager::RAW_HTML,
                'raw' => esc_html__('Download the table as HTML.', 'ultimate-data-table-addon-for-elementor'),
                'content_classes' => 'elementor-descriptor',
            ]
        );
        $this->add_control(
            'html_export_btn',
            [
                'type' => Controls_Manager::BUTTON,
                'label' => esc_html__('Export', 'ultimate-data-table-addon-for-elementor'),
                'text' => esc_html__('Export HTML', 'ultimate-data-table-addon-for-elementor'),
                'event' => 'udt:html:export',
            ]
        );
        $this->add_control(
            'html_copy_btn',
            [
                'type' => Controls_Manager::BUTTON,
                'label' => esc_html__('Copy', 'ultimate-data-table-addon-for-elementor'),
                'text' => esc_html__('Copy HTML', 'ultimate-data-table-addon-for-elementor'),
                'event' => 'udt:html:copy',
            ]
        );
        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->end_controls_section();
    }

    /**
     * Extension point: Pro adds its CSV and Excel import/export controls here,
     * above the HTML controls.
     */
    protected function register_import_export_extra_controls() {}

    protected function register_header_content_section() {
        // Header Content Start
        $this->start_controls_section(
            'content_table_header',
            [
                'label' => esc_html__( 'Table Header', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );
            $repeaterHeader = new Repeater();
            $repeaterHeader->start_controls_tabs( 'table_header_tabs' );
                $repeaterHeader->start_controls_tab(
                    'table_header_content_tab',
                    [
                        'label' => esc_html__( 'Content', 'ultimate-data-table-addon-for-elementor' ),
                    ]
                );
                    $repeaterHeader->add_control(
                        'row', [
                            'label' => esc_html__( 'New Row', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::SWITCHER,
                            'label_off' => esc_html__( 'No', 'ultimate-data-table-addon-for-elementor' ),
                            'label_on' => esc_html__( 'Yes', 'ultimate-data-table-addon-for-elementor' ),
                            'description' => esc_html__( 'Start a new header row with this cell.', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                    $this->add_row_type_control( $repeaterHeader, false );
                    $repeaterHeader->add_control(
                        'text', [
                            'label' => esc_html__( 'Text', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::TEXT,
                            'label_block' => true,
                            'placeholder' => esc_html__( 'Table Header', 'ultimate-data-table-addon-for-elementor' ),
                            'default' => esc_html__( 'Table Header', 'ultimate-data-table-addon-for-elementor' ),
                            'dynamic' => [
                                'active' => true,
                            ],
                            'separator' => 'before'
                        ]
                    );
                $repeaterHeader->end_controls_tab();

                $repeaterHeader->start_controls_tab(
                    'table_header_style_tab',
                    [
                        'label' => esc_html__( 'Style', 'ultimate-data-table-addon-for-elementor' ),
                    ]
                );
                    $repeaterHeader->add_control(
                        'align', [
                            'label' => esc_html__( 'Alignment', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::CHOOSE,
                            'options' => [
                                'left' => [
                                    'title' => esc_html__( 'Left', 'ultimate-data-table-addon-for-elementor' ),
                                    'icon' => 'eicon-text-align-left',
                                ],
                                'center' => [
                                    'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ),
                                    'icon' => 'eicon-text-align-center',
                                ],
                                'right' => [
                                    'title' => esc_html__( 'Right', 'ultimate-data-table-addon-for-elementor' ),
                                    'icon' => 'eicon-text-align-right',
                                ],
                                'justify' => [
                                    'title' => esc_html__( 'Justified', 'ultimate-data-table-addon-for-elementor' ),
                                    'icon' => 'eicon-text-align-justify',
                                ],
                            ],
                            'default' => '',
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header {{CURRENT_ITEM}}' => 'text-align: {{VALUE}};',
                            ]
                        ]
                    );
                    $repeaterHeader->add_control(
                        'this_color',
                        [
                            'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::COLOR,
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header {{CURRENT_ITEM}}' => 'color: {{VALUE}}',
                            ],
                        ]
                    );
                    $repeaterHeader->add_control(
                        'this_background',
                        [
                            'label' => esc_html__( 'Background Color', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::COLOR,
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header {{CURRENT_ITEM}}' => 'background-color: {{VALUE}}',
                            ],
                        ]
                    );
                $repeaterHeader->end_controls_tab();

                $repeaterHeader->start_controls_tab(
                    'table_header_advance_tab',
                    [
                        'label' => esc_html__( 'Advanced', 'ultimate-data-table-addon-for-elementor' ),
                    ]
                );
                    $repeaterHeader->add_control(
                        'colspan', [
                            'label' => esc_html__( 'colSpan', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::SWITCHER,
                            'label_off' => esc_html__( 'No', 'ultimate-data-table-addon-for-elementor' ),
                            'label_on' => esc_html__( 'Yes', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                    $repeaterHeader->add_control(
                        'colspannumber', [
                            'label' => esc_html__( 'colSpan Number', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::TEXT,
                            'condition' => [
                                'colspan' => 'yes',
                            ],
                            'placeholder' => esc_html__( '1', 'ultimate-data-table-addon-for-elementor' ),
                            'default' => esc_html__( '1', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                    $repeaterHeader->add_control(
                        'rowspan', [
                            'label' => esc_html__( 'rowSpan', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::SWITCHER,
                            'label_off' => esc_html__( 'No', 'ultimate-data-table-addon-for-elementor' ),
                            'label_on' => esc_html__( 'Yes', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                    $repeaterHeader->add_control(
                        'rowspannumber', [
                            'label' => esc_html__( 'rowSpan Number', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::TEXT,
                            'condition' => [
                                'rowspan' => 'yes',
                            ],
                            'placeholder' => esc_html__( '1', 'ultimate-data-table-addon-for-elementor' ),
                            'default' => esc_html__( '1', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                    $repeaterHeader->add_control(
                        'customwidth', [
                            'label' => esc_html__( 'Custom Width', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::SWITCHER,
                            'label_off' => esc_html__( 'No', 'ultimate-data-table-addon-for-elementor' ),
                            'label_on' => esc_html__( 'Yes', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                    $repeaterHeader->add_control(
                        'width', [
                            'label' => esc_html__( 'Width', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::SLIDER,
                            'condition' => [
                                'customwidth' => 'yes',
                            ],
                            'range' => [
                                '%' => [
                                    'min' => 0,
                                    'max' => 100,
                                ],
                                'px' => [
                                    'min' => 1,
                                    'max' => 1000,
                                ],
                            ],
                            'default' => [
                                'size' => 30,
                                'unit' => '%',
                            ],
                            'size_units' => [ '%', 'px' ],
                            'selectors' => [ '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header {{CURRENT_ITEM}}' => 'width: {{SIZE}}{{UNIT}};',
                            ]
                        ]
                    );
                $repeaterHeader->end_controls_tab();
            $repeaterHeader->end_controls_tabs();

            $this->add_control(
                'table_header',
                [
                    'label' => esc_html__( 'Table Header Cell', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::REPEATER,
                    'fields' => $repeaterHeader->get_controls(),
                    'default' => [
                        [
                            'text' => esc_html__( 'Table Header', 'ultimate-data-table-addon-for-elementor' ),
                        ],
                        [
                            'text' => esc_html__( 'Table Header', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    ],
                    'title_field' => '{{{ text }}}',
                ]
            );
        $this->end_controls_section();
        // Header Content End
    }

    protected function register_body_content_section() {
        // Body Content Start
        $this->start_controls_section(
            'content_table_body',
            [
                'label' => esc_html__( 'Table Body', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );
            $repeaterBody = new Repeater();
            $repeaterBody->start_controls_tabs( 'table_header_tabs' );
                $repeaterBody->start_controls_tab(
                    'table_body_content_tab',
                    [
                        'label' => esc_html__( 'Content', 'ultimate-data-table-addon-for-elementor' ),
                    ]
                );
                    $repeaterBody->add_control(
                        'row', [
                            'label' => esc_html__( 'New Row', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::SWITCHER,
                            'label_off' => esc_html__( 'No', 'ultimate-data-table-addon-for-elementor' ),
                            'label_on' => esc_html__( 'Yes', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                    $this->add_row_type_control( $repeaterBody, true );
                    $repeaterBody->add_control(
                        'text', [
                            'label' => esc_html__( 'Text', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::TEXTAREA,
                            'label_block' => true,
                            'placeholder' => esc_html__( 'Table Data', 'ultimate-data-table-addon-for-elementor' ),
                            'default' => esc_html__( 'Table Data', 'ultimate-data-table-addon-for-elementor' ),
                            'dynamic' => [
                                'active' => true,
                            ],
                            'separator' => 'before'
                        ]
                    );
                $repeaterBody->end_controls_tab();

                $repeaterBody->start_controls_tab(
                    'table_body_style_tab',
                    [
                        'label' => esc_html__( 'Style', 'ultimate-data-table-addon-for-elementor' ),
                    ]
                );
                    $repeaterBody->add_control(
                        'align', [
                            'label' => esc_html__( 'Alignment', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::CHOOSE,
                            'options' => [
                                'left' => [
                                    'title' => esc_html__( 'Left', 'ultimate-data-table-addon-for-elementor' ),
                                    'icon' => 'eicon-text-align-left',
                                ],
                                'center' => [
                                    'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ),
                                    'icon' => 'eicon-text-align-center',
                                ],
                                'right' => [
                                    'title' => esc_html__( 'Right', 'ultimate-data-table-addon-for-elementor' ),
                                    'icon' => 'eicon-text-align-right',
                                ],
                                'justify' => [
                                    'title' => esc_html__( 'Justified', 'ultimate-data-table-addon-for-elementor' ),
                                    'icon' => 'eicon-text-align-justify',
                                ],
                            ],
                            'default' => '',
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body {{CURRENT_ITEM}}' => 'text-align: {{VALUE}};',
                            ],
                            'separator' => 'before'
                        ]
                    );
                    $repeaterBody->add_control(
                        'this_color',
                        [
                            'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::COLOR,
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body {{CURRENT_ITEM}}' => 'color: {{VALUE}}',
                            ],
                        ]
                    );
                    $repeaterBody->add_control(
                        'this_background',
                        [
                            'label' => esc_html__( 'Background Color', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::COLOR,
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body {{CURRENT_ITEM}}' => 'background-color: {{VALUE}};',
                            ],
                        ]
                    );
                $repeaterBody->end_controls_tab();

                $repeaterBody->start_controls_tab(
                    'table_body_advance_tab',
                    [
                        'label' => esc_html__( 'Advanced', 'ultimate-data-table-addon-for-elementor' ),
                    ]
                );
                    $repeaterBody->add_control(
                        'colspan', [
                            'label' => esc_html__( 'colSpan', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::SWITCHER,
                            'label_off' => esc_html__( 'No', 'ultimate-data-table-addon-for-elementor' ),
                            'label_on' => esc_html__( 'Yes', 'ultimate-data-table-addon-for-elementor' ),
                            'separator' => 'before'
                        ]
                    );
                    $repeaterBody->add_control(
                        'colspannumber', [
                            'label' => esc_html__( 'colSpan Number', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::TEXT,
                            'condition' => [
                                'colspan' => 'yes',
                            ],
                            'placeholder' => esc_html__( '1', 'ultimate-data-table-addon-for-elementor' ),
                            'default' => esc_html__( '1', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                    $repeaterBody->add_control(
                        'rowspan', [
                            'label' => esc_html__( 'rowSpan', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::SWITCHER,
                            'label_off' => esc_html__( 'No', 'ultimate-data-table-addon-for-elementor' ),
                            'label_on' => esc_html__( 'Yes', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                    $repeaterBody->add_control(
                        'rowspannumber', [
                            'label' => esc_html__( 'rowSpan Number', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::TEXT,
                            'condition' => [
                                'rowspan' => 'yes',
                            ],
                            'placeholder' => esc_html__( '1', 'ultimate-data-table-addon-for-elementor' ),
                            'default' => esc_html__( '1', 'ultimate-data-table-addon-for-elementor' ),
                        ]
                    );
                $repeaterBody->end_controls_tab();
            $repeaterBody->end_controls_tabs();

            $this->add_control(
                'table_body',
                [
                    'label' => esc_html__( 'Table Body Cell', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => 'udt-repeater',
                    'fields' => $repeaterBody->get_controls(),
                    'default' => [
                        [
                            'text' => esc_html__( 'Table Data', 'ultimate-data-table-addon-for-elementor' ),
                        ],
                        [
                            'text' => esc_html__( 'Table Data', 'ultimate-data-table-addon-for-elementor' ),
                        ],
                    ],
                    'title_field' => '{{{ text }}}',
                ]
            );
        $this->end_controls_section();
        // Body Content Start
    }

    protected function register_configuration_section() {
        // Configuration Content Start
        $this->start_controls_section(
            '_section_datatables',
            [
                'label' => esc_html__( 'Configuration', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );
            $this->add_control(
                'show_search',
                [
                    'label' => esc_html__( 'Enable Search', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SWITCHER,
                    'label_on' => esc_html__( 'Show', 'ultimate-data-table-addon-for-elementor' ),
                    'label_off' => esc_html__( 'Hide', 'ultimate-data-table-addon-for-elementor' ),
                    'return_value' => 'yes',
                    'default' => 'no',
                    'render_type' => 'template',
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'search_label',
                [
                    'label' => esc_html__( 'Label', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::TEXT,
                    'placeholder' => __( 'Search:', 'ultimate-data-table-addon-for-elementor' ),
                    'label_block' => true,
                    'condition' => [
                        'show_search' => 'yes'
                    ],
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'no_data_label',
                [
                    'label' => esc_html__( 'No Data Text', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::TEXT,
                    'placeholder' => __( 'No data found', 'ultimate-data-table-addon-for-elementor' ),
                    'label_block' => true,
                    'condition' => [
                        'show_search' => 'yes'
                    ],
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'show_pagination',
                [
                    'label'        => esc_html__( 'Enable Pagination', 'ultimate-data-table-addon-for-elementor' ),
                    'type'         => Controls_Manager::SWITCHER,
                    'label_on'     => esc_html__( 'Show', 'ultimate-data-table-addon-for-elementor' ),
                    'label_off'    => esc_html__( 'Hide', 'ultimate-data-table-addon-for-elementor' ),
                    'return_value' => 'yes',
                    'default'      => 'no',
                    'render_type' => 'template',
                    'separator' => 'before',
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'pagination_entries_label',
                [
                    'label' => esc_html__( 'Label', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::TEXT,
                    'placeholder' => __( 'Entries per page:', 'ultimate-data-table-addon-for-elementor' ),
                    'label_block' => true,
                    'condition' => [
                        'show_pagination' => 'yes'
                    ],
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'pagination_type',
                [
                    'label' => esc_html__( 'Pagination Type', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SELECT,
                    'default' => '',
                    'options' => [
                        ''                => esc_html__( 'Default', 'ultimate-data-table-addon-for-elementor' ),
                        'simple'          => esc_html__( 'Simple (Prev / Next)', 'ultimate-data-table-addon-for-elementor' ),
                        'simple_numbers'  => esc_html__( 'Simple Numbers', 'ultimate-data-table-addon-for-elementor' ),
                        'numbers'         => esc_html__( 'Numbers Only', 'ultimate-data-table-addon-for-elementor' ),
                        'full'            => esc_html__( 'Full (First / Prev / Next / Last)', 'ultimate-data-table-addon-for-elementor' ),
                        'full_numbers'    => esc_html__( 'Full Numbers', 'ultimate-data-table-addon-for-elementor' ),
                        'first_last_numbers' => esc_html__( 'First + Numbers + Last', 'ultimate-data-table-addon-for-elementor' ),
                    ],
                    'condition' => [
                        'show_pagination' => 'yes'
                    ],
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'enable_ordering',
                [
                    'label'        => esc_html__( 'Enable Ordering', 'ultimate-data-table-addon-for-elementor' ),
                    'type'         => Controls_Manager::SWITCHER,
                    'label_on'     => esc_html__( 'Show', 'ultimate-data-table-addon-for-elementor' ),
                    'label_off'    => esc_html__( 'Hide', 'ultimate-data-table-addon-for-elementor' ),
                    'return_value' => 'yes',
                    'default'      => 'no',
                    'render_type' => 'template',
                    'separator' => 'before',
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'show_tableinfo',
                [
                    'label'        => esc_html__( 'Show Table Info', 'ultimate-data-table-addon-for-elementor' ),
                    'type'         => Controls_Manager::SWITCHER,
                    'label_on'     => esc_html__( 'Show', 'ultimate-data-table-addon-for-elementor' ),
                    'label_off'    => esc_html__( 'Hide', 'ultimate-data-table-addon-for-elementor' ),
                    'return_value' => 'yes',
                    'default'      => 'no',
                    'render_type' => 'template',
                    'separator' => 'before',
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'info_text',
                [
                    'label' => esc_html__( 'Info Text', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::TEXT,
                    'placeholder' => __( 'Showing _START_ to _END_ of _TOTAL_ entries', 'ultimate-data-table-addon-for-elementor' ),
                    'label_block' => true,
                    'condition' => [
                        'show_tableinfo' => 'yes'
                    ],
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'info_after_filter',
                [
                    'label' => esc_html__( 'Info Text After Filter', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::TEXT,
                    'placeholder' => __( '(filtered from _MAX_ total entries)', 'ultimate-data-table-addon-for-elementor' ),
                    'label_block' => true,
                    'condition' => [
                        'show_tableinfo' => 'yes'
                    ],
                    'frontend_available' => true
                ]
            );
            $this->add_control(
                'info_text_help',
                [
                    'type' => Controls_Manager::RAW_HTML,
                    'raw'  => '
                        <code>_START_</code> = First visible row number<br>
                        <code>_END_</code>   = Last visible row number<br>
                        <code>_TOTAL_</code> = Total number of entries<br>
                        <code>_MAX_</code>   = Total entries before filtering
                    ',
                    'content_classes' => 'rs-panel-notice',
                    'condition' => [
                        'show_tableinfo' => 'yes'
                    ],
                ]
            );
        $this->end_controls_section();
        // Configuration Content End
    }

    /**
     * Extension point: Pro adds its form integration section here,
     * after the Configuration section.
     */
    protected function register_integration_section() {}

    protected function register_global_style_section() {
        // Table Global Style Start
        $this->start_controls_section(
            'section_table_style',
            [
                'label' => esc_html__( 'Table Global', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );
            $this->add_responsive_control(
                'table_margin',
                [
                    'label' => esc_html__( 'Wrapper Margin', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row.dt-layout-table' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'table_padding',
                [
                    'label' => esc_html__( 'Inner Cell Padding', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table td,{{WRAPPER}} .ultimate-data-table table th' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'word_break',
                [
                    'label' => esc_html__( 'Word Break', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SELECT,
                    'default' => '',
                    'options' => [
                        '' => esc_html__( 'Default', 'ultimate-data-table-addon-for-elementor' ),
                        'unset' => esc_html__( 'Break Words', 'ultimate-data-table-addon-for-elementor' ),
                        'nowrap' => esc_html__( 'No Break', 'ultimate-data-table-addon-for-elementor' ),
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row table th,
                        {{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row table td' => 'white-space: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'g_border_style',
                [
                    'label' => esc_html__( 'Border Style', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SELECT,
                    'default' => '',
                    'options' => [
                        '' => esc_html__( 'Default', 'ultimate-data-table-addon-for-elementor' ),
                        'none' => esc_html__( 'None', 'ultimate-data-table-addon-for-elementor' ),
                        'solid' => esc_html__( 'Solid', 'ultimate-data-table-addon-for-elementor' ),
                        'dotted' => esc_html__( 'Dotted', 'ultimate-data-table-addon-for-elementor' ),
                        'dashed' => esc_html__( 'Dashed', 'ultimate-data-table-addon-for-elementor' ),
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table' => '--borderStyle: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'g_border_width',
                [
                    'label' => esc_html__( 'Border Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table' => '--borderWidth: {{SIZE}}{{UNIT}};',
                    ],
                    'condition' => [
                        'g_border_style!' => ['none', ''],
                    ]
                ]
            );
            $this->add_control(
                'g_border_color',
                [
                    'label' => esc_html__( 'Border Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table' => '--borderColor: {{VALUE}}',
                    ],
                    'condition' => [
                        'g_border_style!' => ['none', ''],
                    ]
                ]
            );
        $this->end_controls_section();
        // Table Global Style End
    }

    protected function register_header_style_section() {
        // Header Style Start
        $this->start_controls_section(
            'table_header_style',
            [
                'label' => esc_html__( 'Table Header', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );
            $this->add_responsive_control(
                'header_align',
                [
                    'label' => esc_html__( 'Alignment', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'left' => [
                            'title' => esc_html__( 'Left', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-left',
                        ],
                        'center' => [
                            'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-center',
                        ],
                        'right' => [
                            'title' => esc_html__( 'Right', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-right',
                        ],
                        'justify' => [
                            'title' => esc_html__( 'Justified', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-justify',
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header th, {{WRAPPER}} .ultimate-data-table table tr.udt-row-header th' => 'text-align: {{VALUE}};',
                    ],
                ]
            );
            $this->add_control(
                'header_text_color',
                [
                    'label' => esc_html__( 'Text Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header th, {{WRAPPER}} .ultimate-data-table table tr.udt-row-header th' => 'color: {{VALUE}};',
                    ]
                ]
            );
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'header_typography',
                    'selector' => '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header th, {{WRAPPER}} .ultimate-data-table table tr.udt-row-header th',
                ]
            );
            $this->add_control(
                'header_bg_color',
                [
                    'label' => esc_html__( 'Background Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header th, {{WRAPPER}} .ultimate-data-table table tr.udt-row-header th' => 'background-color: {{VALUE}};',
                    ]
                ]
            );
            $this->add_responsive_control(
                'header_border_style',
                [
                    'label' => esc_html__( 'Border Style', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SELECT,
                    'default' => '',
                    'options' => [
                        '' => esc_html__( 'Default', 'ultimate-data-table-addon-for-elementor' ),
                        'none' => esc_html__( 'None', 'ultimate-data-table-addon-for-elementor' ),
                        'solid' => esc_html__( 'Solid', 'ultimate-data-table-addon-for-elementor' ),
                        'dotted' => esc_html__( 'Dotted', 'ultimate-data-table-addon-for-elementor' ),
                        'dashed' => esc_html__( 'Dashed', 'ultimate-data-table-addon-for-elementor' ),
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header, {{WRAPPER}} .ultimate-data-table table tr.udt-row-header' => '--borderStyle: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'header_border_width',
                [
                    'label' => esc_html__( 'Border Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header, {{WRAPPER}} .ultimate-data-table table tr.udt-row-header' => '--borderWidth: {{SIZE}}{{UNIT}};',
                    ],
                    'condition' => [
                        'header_border_style!' => ['none', ''],
                    ]
                ]
            );
            $this->add_control(
                'header_border_color',
                [
                    'label' => esc_html__( 'Border Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header, {{WRAPPER}} .ultimate-data-table table tr.udt-row-header' => '--borderColor: {{VALUE}}',
                    ],
                    'condition' => [
                        'header_border_style!' => ['none', ''],
                    ]
                ]
            );
            $this->add_responsive_control(
                'header_cells_padding',
                [
                    'label' => esc_html__( 'Cell Padding', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-header th, {{WRAPPER}} .ultimate-data-table table tr.udt-row-header th' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
        $this->end_controls_section();
        // Header Style End
    }

    protected function register_body_style_section() {
        // Body Style Start
        $this->start_controls_section(
            'table_body_style',
            [
                'label' => esc_html__( 'Table Body', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );
            $this->add_responsive_control(
                'body_align',
                [
                    'label' => esc_html__( 'Alignment', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'left' => [
                            'title' => esc_html__( 'Left', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-left',
                        ],
                        'center' => [
                            'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-center',
                        ],
                        'right' => [
                            'title' => esc_html__( 'Right', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-right',
                        ],
                        'justify' => [
                            'title' => esc_html__( 'Justified', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-justify',
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body' => 'text-align: {{VALUE}};',
                    ],
                ]
            );
            $this->add_control(
                'body_text_color',
                [
                    'label' => esc_html__( 'Text Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body td' => 'color: {{VALUE}};',
                    ]
                ]
            );
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'body_typography',
                    'selector' => '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body td',
                ]
            );
            $this->add_control(
                'body_bg_color',
                [
                    'label' => esc_html__( 'Background Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body' => 'background-color: {{VALUE}};',
                    ]
                ]
            );
            $this->add_control(
                'striped_bg',
                [
                    'label' => esc_html__( 'Striped Background', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SWITCHER,
                    'label_off' => esc_html__( 'No', 'ultimate-data-table-addon-for-elementor' ),
                    'label_on' => esc_html__( 'Yes', 'ultimate-data-table-addon-for-elementor' ),
                ]
            );
            $this->add_control(
                'striped_bg_color',
                [
                    'label' => esc_html__( 'Secondary Background Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'condition' => [
                        'striped_bg' => 'yes',
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body tr:nth-child(odd)' => 'background-color: {{VALUE}};',
                    ]
                ]
            );
            $this->add_responsive_control(
                'body_border_style',
                [
                    'label' => esc_html__( 'Border Style', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SELECT,
                    'default' => '',
                    'options' => [
                        '' => esc_html__( 'Default', 'ultimate-data-table-addon-for-elementor' ),
                        'none' => esc_html__( 'None', 'ultimate-data-table-addon-for-elementor' ),
                        'solid' => esc_html__( 'Solid', 'ultimate-data-table-addon-for-elementor' ),
                        'dotted' => esc_html__( 'Dotted', 'ultimate-data-table-addon-for-elementor' ),
                        'dashed' => esc_html__( 'Dashed', 'ultimate-data-table-addon-for-elementor' ),
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body' => '--borderStyle: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'body_border_width',
                [
                    'label' => esc_html__( 'Border Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body' => '--borderWidth: {{SIZE}}{{UNIT}};',
                    ],
                    'condition' => [
                        'body_border_style!' => ['none', ''],
                    ]
                ]
            );
            $this->add_control(
                'body_border_color',
                [
                    'label' => esc_html__( 'Border Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body' => '--borderColor: {{VALUE}}',
                    ],
                    'condition' => [
                        'body_border_style!' => ['none', ''],
                    ]
                ]
            );
            $this->register_body_style_extra_controls();
            $this->add_responsive_control(
                'body_cells_padding',
                [
                    'label' => $this->get_body_cells_padding_label(),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table table .ultimate-data-table-body td' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
        $this->end_controls_section();
        // Body Style End
    }

    protected function register_section_heading_style_section() {
        $selector = '{{WRAPPER}} .ultimate-data-table table tr.udt-row-heading th';

        $this->start_controls_section(
            'section_heading_style',
            [
                'label' => esc_html__( 'Section Heading', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );
            $this->add_responsive_control(
                'section_heading_align',
                [
                    'label' => esc_html__( 'Alignment', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'left' => [
                            'title' => esc_html__( 'Left', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-left',
                        ],
                        'center' => [
                            'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-center',
                        ],
                        'right' => [
                            'title' => esc_html__( 'Right', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-right',
                        ],
                    ],
                    'selectors' => [
                        $selector => 'text-align: {{VALUE}};',
                    ],
                ]
            );
            $this->add_control(
                'section_heading_text_color',
                [
                    'label' => esc_html__( 'Text Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        $selector => 'color: {{VALUE}};',
                    ],
                ]
            );
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'section_heading_typography',
                    'selector' => $selector,
                ]
            );
            $this->add_control(
                'section_heading_bg_color',
                [
                    'label' => esc_html__( 'Background Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        $selector => 'background-color: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'section_heading_padding',
                [
                    'label' => esc_html__( 'Cell Padding', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
        $this->end_controls_section();
    }

    protected function register_row_column_style_section() {
        // Row/Column Style End
        $this->start_controls_section(
            'section_g_row_col_style',
            [
                'label' => esc_html__( 'Row/Column', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );
            $this->add_control(
                'g_row_ctrl_heading',
                [
                    'label' => esc_html__( 'Row Controls', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                ]
            );
            $this->add_responsive_control(
                'g_row_flex_v_align',
                [
                    'label' => esc_html__( 'Vertical Align', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'flex-start' => [ 'title' => esc_html__( 'Top', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-start-v' ],
                        'center'     => [ 'title' => esc_html__( 'Middle', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-center-v' ],
                        'flex-end'   => [ 'title' => esc_html__( 'Bottom', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-end-v' ],
                    ],
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row' => 'align-items: {{VALUE}} !important;',
                    ],
                ]
            );
            $this->add_responsive_control(
                'g_row_flex_h_align',
                [
                    'label' => esc_html__( 'Horizontal Align', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'flex-start'     => [ 'title' => esc_html__( 'Start', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-start-h' ],
                        'center'         => [ 'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-center-h' ],
                        'flex-end'       => [ 'title' => esc_html__( 'End', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-end-h' ],
                        'space-between'  => [ 'title' => esc_html__( 'Space Between', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-justify-space-between-h' ],
                    ],
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row' => 'justify-content: {{VALUE}} !important;',
                    ],
                ]
            );
            $this->add_responsive_control(
                'g_row_flex_dir',
                [
                    'label' => esc_html__( 'Column Direction', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'row'            => [ 'title' => esc_html__( 'Row', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-justify-start-h' ],
                        'row-reverse'    => [ 'title' => esc_html__( 'Row Reverse', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-wrap' ],
                        'column'         => [ 'title' => esc_html__( 'Column', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-justify-start-v' ],
                        'column-reverse' => [ 'title' => esc_html__( 'Column Reverse', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-wrap' ],
                    ],
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row' => 'flex-direction: {{VALUE}} !important;',
                    ],
                ]
            );
            $this->add_responsive_control(
                'g_row_flex_wrap',
                [
                    'label' => esc_html__( 'Flex Wrap', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'nowrap' => [ 'title' => esc_html__( 'No Wrap', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-nowrap' ],
                        'wrap'   => [ 'title' => esc_html__( 'Wrap', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-wrap' ],
                    ],
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row' => 'flex-wrap: {{VALUE}} !important;',
                    ],
                ]
            );
            $this->add_responsive_control(
                'g_row_flex_gap',
                [
                    'label' => esc_html__( 'Gap Between', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'custom' ],
                    'range' => [
                        'px' => [ 'min' => 0, 'max' => 1000 ],
                        '%' => [ 'min' => 0, 'max' => 100 ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row' => 'gap: {{SIZE}}{{UNIT}} !important;',
                    ],
                ]
            );
            $this->add_responsive_control(
                'g_row_margin',
                [
                    'label' => esc_html__( 'Margin', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_control(
                'g_col_ctrl_heading',
                [
                    'label' => esc_html__( 'Column Controls', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                    'separator' => 'before'
                ]
            );
            $this->add_responsive_control(
                'g_col_width',
                [
                    'label' => esc_html__( 'Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-layout-cell:not(.dt-layout-full)' => 'width: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
        $this->end_controls_section();
        // Row/Column Style End
    }

    protected function register_search_style_section() {
        // Search Style Start
        $this->start_controls_section(
            'search_style',
            [
                'label' => esc_html__( 'Search', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_STYLE,
                'condition' =>[
                    'show_search' => 'yes'
                ]
            ]
        );
            $this->add_control(
                'search_wrapper_ctrl_heading',
                [
                    'label' => esc_html__( 'Wrapper', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                ]
            );
            $this->add_responsive_control(
                'search_wrapper_align',
                [
                    'label' => esc_html__( 'Text Align', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'left' => [
                            'title' => esc_html__( 'Left', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-left',
                        ],
                        'center' => [
                            'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-center',
                        ],
                        'right' => [
                            'title' => esc_html__( 'Right', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-right',
                        ],
                    ],
                    'default' => '',
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-layout-cell .dt-search' => 'text-align: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'search_wrapper_width',
                [
                    'label' => esc_html__( 'Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-layout-cell .dt-search' => 'width: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_control(
                'search_label_ctrl_heading',
                [
                    'label' => esc_html__( 'Label', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                    'separator' => 'before'
                ]
            );
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'search_label_typo',
                    'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search label',
                ]
            );
            $this->add_control(
                'search_label_color',
                [
                    'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search label' => 'color: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'search_label_margin',
                [
                    'label' => esc_html__( 'Margin', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search label' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_control(
                'search_input_ctrl_heading',
                [
                    'label' => esc_html__( 'Input', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                    'separator' => 'before'
                ]
            );
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'search_input_typo',
                    'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search input',
                ]
            );
            $this->add_control(
                'search_input_color',
                [
                    'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search input' => 'color: {{VALUE}};',
                    ],
                ]
            );
            $this->add_control(
                'search_input_background',
                [
                    'label' => esc_html__( 'Background', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search input' => 'background-color: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'search_input_padding',
                [
                    'label' => esc_html__( 'Padding', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search input' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'search_input_radius',
                [
                    'label' => esc_html__( 'Border Radius', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search input' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'search_input_min_width',
                [
                    'label' => esc_html__( 'Min Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search input' => 'min-width: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'search_input_height',
                [
                    'label' => esc_html__( 'Height', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search input' => 'height: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'search_input_border_style',
                [
                    'label' => esc_html__( 'Border Style', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SELECT,
                    'default' => '',
                    'options' => [
                        '' => esc_html__( 'Default', 'ultimate-data-table-addon-for-elementor' ),
                        'none' => esc_html__( 'None', 'ultimate-data-table-addon-for-elementor' ),
                        'solid' => esc_html__( 'Solid', 'ultimate-data-table-addon-for-elementor' ),
                        'dotted' => esc_html__( 'Dotted', 'ultimate-data-table-addon-for-elementor' ),
                        'dashed' => esc_html__( 'Dashed', 'ultimate-data-table-addon-for-elementor' ),
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search' => '--borderStyle: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'search_input_border_width',
                [
                    'label' => esc_html__( 'Border Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search' => '--borderWidth: {{SIZE}}{{UNIT}};',
                    ],
                    'condition' => [
                        'search_input_border_style!' => ['none', ''],
                    ]
                ]
            );
            $this->add_control(
                'search_input_border_color',
                [
                    'label' => esc_html__( 'Border Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-search' => '--borderColor: {{VALUE}}',
                    ],
                    'condition' => [
                        'search_input_border_style!' => ['none', ''],
                    ]
                ]
            );
        $this->end_controls_section();
        // Search Style End
    }

    protected function register_entries_dropdown_style_section() {
        // Entries Dropdown Style Start
        $this->start_controls_section(
            'entries_dropdown_style',
            [
                'label' => esc_html__( 'Entries Dropdown', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_STYLE,
                'condition' =>[
                    'show_pagination' => 'yes'
                ]
            ]
        );
            $this->add_control(
                'entries_dropdown_wrapper_ctrl_heading',
                [
                    'label' => esc_html__( 'Wrapper', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_wrapper_align',
                [
                    'label' => esc_html__( 'Text Align', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'left' => [
                            'title' => esc_html__( 'Left', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-left',
                        ],
                        'center' => [
                            'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-center',
                        ],
                        'right' => [
                            'title' => esc_html__( 'Right', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-right',
                        ],
                    ],
                    'default' => '',
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-layout-cell .dt-length' => 'text-align: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_wrapper_width',
                [
                    'label' => esc_html__( 'Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-layout-cell .dt-length' => 'width: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_control(
                'entries_dropdown_label_ctrl_heading',
                [
                    'label' => esc_html__( 'Label', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                    'separator' => 'before'
                ]
            );
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'entries_dropdown_label_typo',
                    'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length label',
                ]
            );
            $this->add_control(
                'entries_dropdown_label_color',
                [
                    'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length label' => 'color: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_label_margin',
                [
                    'label' => esc_html__( 'Margin', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length label' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_control(
                'entries_dropdown_ctrl_heading',
                [
                    'label' => esc_html__( 'Dropdown', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                    'separator' => 'before'
                ]
            );
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'entries_dropdown_typo',
                    'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length select',
                ]
            );
            $this->add_control(
                'entries_dropdown_color',
                [
                    'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length select' => 'color: {{VALUE}};',
                    ],
                ]
            );
            $this->add_control(
                'entries_dropdown_background',
                [
                    'label' => esc_html__( 'Background', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length select' => 'background-color: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_padding',
                [
                    'label' => esc_html__( 'Padding', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length select' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_radius',
                [
                    'label' => esc_html__( 'Border Radius', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length select' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_min_width',
                [
                    'label' => esc_html__( 'Min Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length select' => 'min-width: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_height',
                [
                    'label' => esc_html__( 'Height', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length select' => 'height: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_border_style',
                [
                    'label' => esc_html__( 'Border Style', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SELECT,
                    'default' => '',
                    'options' => [
                        '' => esc_html__( 'Default', 'ultimate-data-table-addon-for-elementor' ),
                        'none' => esc_html__( 'None', 'ultimate-data-table-addon-for-elementor' ),
                        'solid' => esc_html__( 'Solid', 'ultimate-data-table-addon-for-elementor' ),
                        'dotted' => esc_html__( 'Dotted', 'ultimate-data-table-addon-for-elementor' ),
                        'dashed' => esc_html__( 'Dashed', 'ultimate-data-table-addon-for-elementor' ),
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length' => '--borderStyle: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_border_width',
                [
                    'label' => esc_html__( 'Border Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length' => '--borderWidth: {{SIZE}}{{UNIT}};',
                    ],
                    'condition' => [
                        'entries_dropdown_border_style!' => ['none', ''],
                    ]
                ]
            );
            $this->add_control(
                'entries_dropdown_border_color',
                [
                    'label' => esc_html__( 'Border Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length' => '--borderColor: {{VALUE}}',
                    ],
                    'condition' => [
                        'entries_dropdown_border_style!' => ['none', ''],
                    ]
                ]
            );
            $this->add_control(
                'entries_dropdown_icon_ctrl_heading',
                [
                    'label' => esc_html__( 'Icon', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                    'separator' => 'before'
                ]
            );
            $this->add_control(
                'entries_dropdown_icon_color',
                [
                    'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row  .dt-length:after' => 'color: {{VALUE}} !important;',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_icon_size',
                [
                    'label' => esc_html__( 'Size', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row  .dt-length:after' => 'font-size: {{SIZE}}{{UNIT}} !important;',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_icon_position_x',
                [
                    'label' => esc_html__( 'Position X', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length:after' => 'right: {{SIZE}}{{UNIT}} !important;',
                    ],
                ]
            );
            $this->add_responsive_control(
                'entries_dropdown_icon_position_y',
                [
                    'label' => esc_html__( 'Position Y', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-length:after' => 'bottom: {{SIZE}}{{UNIT}} !important;',
                    ],
                ]
            );
        $this->end_controls_section();
        // Entries Dropdown Style End
    }

    protected function register_pagination_style_section() {
        // Pagination Style Start
        $this->start_controls_section(
            'pagination_style',
            [
                'label' => esc_html__( 'Pagination', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_STYLE,
                'condition' =>[
                    'show_pagination' => 'yes'
                ]
            ]
        );
            $this->add_control(
                'pagination_wrapper_ctrl_heading',
                [
                    'label' => esc_html__( 'Wrapper', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                ]
            );
            $this->add_responsive_control(
                'pagination_wrapper_width',
                [
                    'label' => esc_html__( 'Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging' => 'width: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'pagination_wrapper_flex_v_align',
                [
                    'label' => esc_html__( 'Vertical Align', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'flex-start' => [ 'title' => esc_html__( 'Top', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-start-v' ],
                        'center'     => [ 'title' => esc_html__( 'Middle', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-center-v' ],
                        'flex-end'   => [ 'title' => esc_html__( 'Bottom', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-end-v' ],
                    ],
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav' => 'align-items: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'pagination_wrapper_flex_h_align',
                [
                    'label' => esc_html__( 'Horizontal Align', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'flex-start'     => [ 'title' => esc_html__( 'Start', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-start-h' ],
                        'center'         => [ 'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-center-h' ],
                        'flex-end'       => [ 'title' => esc_html__( 'End', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-align-end-h' ],
                        'space-between'  => [ 'title' => esc_html__( 'Space Between', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-justify-space-between-h' ],
                    ],
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav' => 'justify-content: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'pagination_wrapper_flex_dir',
                [
                    'label' => esc_html__( 'Column Direction', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'row'            => [ 'title' => esc_html__( 'Row', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-justify-start-h' ],
                        'row-reverse'    => [ 'title' => esc_html__( 'Row Reverse', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-wrap' ],
                        'column'         => [ 'title' => esc_html__( 'Column', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-justify-start-v' ],
                        'column-reverse' => [ 'title' => esc_html__( 'Column Reverse', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-wrap' ],
                    ],
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav' => 'flex-direction: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'pagination_wrapper_flex_wrap',
                [
                    'label' => esc_html__( 'Flex Wrap', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'nowrap' => [ 'title' => esc_html__( 'No Wrap', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-nowrap' ],
                        'wrap'   => [ 'title' => esc_html__( 'Wrap', 'ultimate-data-table-addon-for-elementor' ), 'icon' => 'eicon-wrap' ],
                    ],
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav' => 'flex-wrap: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'pagination_wrapper_flex_gap',
                [
                    'label' => esc_html__( 'Gap Between', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'custom' ],
                    'range' => [
                        'px' => [ 'min' => 0, 'max' => 1000 ],
                        '%' => [ 'min' => 0, 'max' => 100 ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav' => 'gap: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );

            $this->add_control(
                'pagination_item_ctrl_heading',
                [
                    'label' => esc_html__( 'Item', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                    'separator' => 'before'
                ]
            );
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'pagination_item_typography',
                    'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button',
                ]
            );
            $this->add_responsive_control(
                'pagination_item_padding',
                [
                    'label' => esc_html__( 'Padding', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'pagination_item_radius',
                [
                    'label' => esc_html__( 'Border Radius', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', '%', 'em', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'pagination_item_width',
                [
                    'label' => esc_html__( 'Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button' => 'width: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'pagination_item_height',
                [
                    'label' => esc_html__( 'Height', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button' => 'height: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->start_controls_tabs( 'pagination_item_style_tabs' );
                $this->start_controls_tab(
                    'pagination_item_style_normal_tab',
                    [
                        'label' => esc_html__( 'Normal', 'ultimate-data-table-addon-for-elementor' ),
                    ]
                );
                    $this->add_control(
                        'pagination_item_color',
                        [
                            'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::COLOR,
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button' => 'color: {{VALUE}} !important;',
                            ],
                        ]
                    );
                    $this->add_group_control(
                        Group_Control_Background::get_type(),
                        [
                            'name' => 'pagination_item_background',
                            'types' => [ 'classic', 'gradient' ],
                            'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button',
                        ]
                    );
                    $this->add_group_control(
                        Group_Control_Border::get_type(),
                        [
                            'name' => 'pagination_item_border',
                            'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button',
                        ]
                    );
                $this->end_controls_tab();
                $this->start_controls_tab(
                    'pagination_item_style_hover_tab',
                    [
                        'label' => esc_html__( 'Hover', 'ultimate-data-table-addon-for-elementor' ),
                    ]
                );
                    $this->add_control(
                        'pagination_item_color_hover',
                        [
                            'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::COLOR,
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button:hover' => 'color: {{VALUE}} !important;',
                            ],
                        ]
                    );
                    $this->add_group_control(
                        Group_Control_Background::get_type(),
                        [
                            'name' => 'pagination_item_background_hover',
                            'types' => [ 'classic', 'gradient' ],
                            'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button:hover',
                        ]
                    );
                    $this->add_control(
                        'pagination_item_border_color_hover',
                        [
                            'label' => esc_html__( 'Border Color', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::COLOR,
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button:hover' => 'border-color: {{VALUE}}',
                            ],
                        ]
                    );
                $this->end_controls_tab();
                $this->start_controls_tab(
                    'pagination_item_style_active_tab',
                    [
                        'label' => esc_html__( 'Active', 'ultimate-data-table-addon-for-elementor' ),
                    ]
                );
                    $this->add_control(
                        'pagination_item_color_active',
                        [
                            'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::COLOR,
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button.current' => 'color: {{VALUE}} !important;',
                            ],
                        ]
                    );
                    $this->add_group_control(
                        Group_Control_Background::get_type(),
                        [
                            'name' => 'pagination_item_background_active',
                            'types' => [ 'classic', 'gradient' ],
                            'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button.current',
                        ]
                    );
                    $this->add_control(
                        'pagination_item_border_color_active',
                        [
                            'label' => esc_html__( 'Border Color', 'ultimate-data-table-addon-for-elementor' ),
                            'type' => Controls_Manager::COLOR,
                            'selectors' => [
                                '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-paging nav .dt-paging-button.current' => 'border-color: {{VALUE}}',
                            ],
                        ]
                    );
                $this->end_controls_tab();
            $this->end_controls_tabs();
        $this->end_controls_section();
        // Pagination Style End
    }

    protected function register_info_style_section() {
        // Info Style Start
        $this->start_controls_section(
            'tableinfo_style',
            [
                'label' => esc_html__( 'Info Style', 'ultimate-data-table-addon-for-elementor' ),
                'tab' => Controls_Manager::TAB_STYLE,
                'condition' =>[
                    'show_tableinfo' => 'yes'
                ]
            ]
        );
            $this->add_control(
                'tableinfo_wrapper_ctrl_heading',
                [
                    'label' => esc_html__( 'Wrapper', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                ]
            );
            $this->add_responsive_control(
                'tableinfo_wrapper_align',
                [
                    'label' => esc_html__( 'Text Align', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::CHOOSE,
                    'options' => [
                        'left' => [
                            'title' => esc_html__( 'Left', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-left',
                        ],
                        'center' => [
                            'title' => esc_html__( 'Center', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-center',
                        ],
                        'right' => [
                            'title' => esc_html__( 'Right', 'ultimate-data-table-addon-for-elementor' ),
                            'icon' => 'eicon-text-align-right',
                        ],
                    ],
                    'default' => '',
                    'toggle' => true,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-layout-cell .dt-info' => 'text-align: {{VALUE}};',
                    ],
                ]
            );
            $this->add_responsive_control(
                'tableinfo_wrapper_width',
                [
                    'label' => esc_html__( 'Width', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::SLIDER,
                    'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 1000,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-info' => 'width: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );
            $this->add_control(
                'tableinfo_text_ctrl_heading',
                [
                    'label' => esc_html__( 'Text', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::HEADING,
                    'classes' => 'rs-control-type-heading',
                    'separator' => 'before'
                ]
            );
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'tableinfo_text_typography',
                    'selector' => '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-info',
                ]
            );
            $this->add_control(
                'tableinfo_text_color',
                [
                    'label' => esc_html__( 'Color', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-info' => 'color: {{VALUE}}',
                    ],
                ]
            );
            $this->add_responsive_control(
                'tableinfo_text_margin',
                [
                    'label' => esc_html__( 'Margin', 'ultimate-data-table-addon-for-elementor' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', 'em', 'rem', 'custom' ],
                    'selectors' => [
                        '{{WRAPPER}} .ultimate-data-table .dt-container .dt-layout-row .dt-info' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );
        $this->end_controls_section();
        // Info Style End
    }

    /**
     * Extension point: Pro adds its Integrated Form style section here, last in the Style tab.
     */
    protected function register_integrated_form_style_section() {}

    /**
     * Extension point: Pro adds the integration popup ID to the table wrapper here.
     */
    protected function add_table_wrapper_render_attributes( $settings ) {}

    /**
     * Extension point: Pro adds the user's custom attributes to the table body here.
     */
    protected function add_table_body_render_attributes( $settings ) {}

    protected function get_body_row_open_tag( $row_type ) {
        return '' === $row_type ? '<tr>' : '<tr class="udt-row-' . $row_type . '">';
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $unique   = 'uni-' . $this->get_id();

        $this->add_render_attribute( 'table_wrapper', 'class', 'ultimate-data-table' );
        $this->add_table_wrapper_render_attributes( $settings );

        $this->add_render_attribute( 'table_body_wrapper', 'class', 'ultimate-data-table-body' );
        $this->add_table_body_render_attributes( $settings );
        ?>

        <div <?php $this->print_render_attribute_string( 'table_wrapper' ); ?>>
            <table id="<?php echo esc_attr( 'ultimate-datatable-' . $unique ); ?>">
                <thead class="ultimate-data-table-header">
                    <?php $header_count = $this->render_header(); ?>
                </thead>

                <tbody <?php $this->print_render_attribute_string( 'table_body_wrapper' ); ?>>
                    <?php
                    $cell_count = 0;

                    // Real column of each cell: next_column skips columns still
                    // covered by a rowspan from above, and moves past colspans
                    $next_column   = 1;
                    $row_spans     = []; // column => rows it stays covered below this one
                    $covered       = []; // columns covered in the current row

                    $body_items = isset( $settings['table_body'] ) ? (array) $settings['table_body'] : [];
                    $row_info   = [];
                    $row_start  = null;
                    foreach ( $body_items as $index => $item ) {
                        if ( null === $row_start || ( isset( $item['row'] ) && 'yes' === $item['row'] ) ) {
                            $row_start              = $index;
                            $row_info[ $row_start ] = [ 'type' => self::get_row_type( $item ), 'cells' => 0 ];
                        }
                        $row_info[ $row_start ]['cells']++;
                    }

                    $row = $row_info ? reset( $row_info ) : [ 'type' => '', 'cells' => 0 ];
                    echo $this->get_body_row_open_tag( $row['type'] );

                    foreach ($body_items as $index => $item) {

                        $table_body_key = $this->get_body_cell_td_render_key( $index );
                        $this->add_inline_editing_attributes( $this->get_body_cell_editing_key( $index ) );

                        if (isset($item['row']) && $item['row'] === 'yes' && $cell_count > 0) {
                            $missing_cells = $header_count - $cell_count;

                            for ($i = 0; $i < $missing_cells; $i++) {
                                echo '<td style="display:none;"></td>';
                            }

                            $row = $row_info[ $index ];
                            echo '</tr>' . $this->get_body_row_open_tag( $row['type'] );
                            $cell_count = 0;

                            $next_column = 1;
                            $covered     = [];
                            foreach ( $row_spans as $col => $remaining ) {
                                if ( $remaining > 0 ) {
                                    $covered[ $col ]   = true;
                                    $row_spans[ $col ] = $remaining - 1;
                                }
                            }
                        }

                        $cell_attr = [];

                        $spans_table = false;

                        if (
                            isset($item['colspan']) &&
                            $item['colspan'] === 'yes' &&
                            !empty($item['colspannumber'])
                        ) {
                            $cell_attr[] = 'colspan=' . intval($item['colspannumber']);

                            $this->add_render_attribute(
                                $table_body_key,
                                'colspan',
                                intval($item['colspannumber'])
                            );
                        } elseif ( 'heading' === $row['type'] && 1 === $row['cells'] && $header_count > 1 ) {
                            $spans_table = true;
                            $this->add_render_attribute( $table_body_key, 'colspan', $header_count );
                        }

                        if (
                            isset($item['rowspan']) &&
                            $item['rowspan'] === 'yes' &&
                            !empty($item['rowspannumber'])
                        ) {
                            $cell_attr[] = 'rowspan=' . intval($item['rowspannumber']);

                            $this->add_render_attribute(
                                $table_body_key,
                                'rowspan',
                                intval($item['rowspannumber'])
                            );
                        }

                        while ( isset( $covered[ $next_column ] ) ) {
                            $next_column++;
                        }

                        $column  = $next_column;
                        $colspan = ( isset( $item['colspan'] ) && 'yes' === $item['colspan'] ) ? max( 1, intval( $item['colspannumber'] ?? 1 ) ) : 1;
                        $rowspan = ( isset( $item['rowspan'] ) && 'yes' === $item['rowspan'] ) ? max( 1, intval( $item['rowspannumber'] ?? 1 ) ) : 1;

                        if ( $spans_table ) {
                            $colspan = $header_count;
                        }

                        for ( $c = $column; $c < $column + $colspan; $c++ ) {
                            if ( $rowspan > 1 ) {
                                $row_spans[ $c ] = $rowspan - 1;
                            }
                        }

                        $next_column += $colspan;

                        if ( '' === $row['type'] ) {
                            $this->add_body_cell_render_attributes( $table_body_key, $item, $index, $column );
                        }

                        $cell_tag = '' === $row['type'] ? 'td' : 'th';

						$this->add_render_attribute( $table_body_key, 'class', 'elementor-repeater-item-' . $item['_id']); ?>
						<<?php echo $cell_tag; ?> <?php $this->print_render_attribute_string($table_body_key); ?>><?php $this->render_body_cell_content( $item, $index ); ?></<?php echo $cell_tag; ?>><?php

                        $cell_count++;
                    }

                    $missing_cells = $header_count - $cell_count;
                    for ($i = 0; $i < $missing_cells; $i++) {
                        echo '<td style="display:none;"></td>';
                    }
                    echo '</tr>';
                    ?>
                </tbody>
            </table>
        </div>

    <?php }

    protected function content_template() {
        ?>
        <#
        var unique = 'uni-' + view.getID();
        #>
        <div class="ultimate-data-table">
            <table id="{{ 'ultimate-datatable-' + unique }}">
                <thead class="ultimate-data-table-header">
                    <?php $this->header_content_template(); ?>
                </thead>

                <tbody class="ultimate-data-table-body">
                    <#
                    var cell_count = 0;

                    var row_info = {};
                    var row_start = null;
                    _.each( settings.table_body, function( item, index ) {
                        if ( null === row_start || 'yes' === item.row ) {
                            row_start = index;
                            row_info[ row_start ] = { type: udt_row_type( item, [ 'heading', 'header' ] ), cells: 0 };
                        }
                        row_info[ row_start ].cells++;
                    } );

                    var body_row = row_info[0] || { type: '', cells: 0 };
                    #>
                    <tr{{{ body_row.type ? ' class="udt-row-' + body_row.type + '"' : '' }}}>
                        <#
                        _.each( settings.table_body, function( item, index ) {
                            var bodyKey = view.getRepeaterSettingKey( 'text', 'table_body', index );
                            view.addInlineEditingAttributes( bodyKey );

                            if ( 'yes' === item.row && cell_count > 0 ) {
                                var missing_cells = header_count - cell_count;
                                for ( var i = 0; i < missing_cells; i++ ) { #>
                                    <td style="display:none;"></td>
                                <# }
                                body_row = row_info[ index ];
                                #></tr><tr{{{ body_row.type ? ' class="udt-row-' + body_row.type + '"' : '' }}}><#
                                cell_count = 0;
                            }

                            if ( 'yes' === item.colspan && item.colspannumber ) {
                                view.addRenderAttribute( bodyKey, 'colspan', parseInt( item.colspannumber, 10 ) );
                            } else if ( 'heading' === body_row.type && 1 === body_row.cells && header_count > 1 ) {
                                view.addRenderAttribute( bodyKey, 'colspan', header_count );
                            }

                            if ( 'yes' === item.rowspan && item.rowspannumber ) {
                                view.addRenderAttribute( bodyKey, 'rowspan', parseInt( item.rowspannumber, 10 ) );
                            }

                            view.addRenderAttribute( bodyKey, 'class', 'elementor-repeater-item-' + item._id );
                        #>
                            <# var cell_tag = body_row.type ? 'th' : 'td'; #>
                            <{{ cell_tag }} {{{ view.getRenderAttributeString( bodyKey ) }}}>{{{ item.text }}}</{{ cell_tag }}>
                        <#
                            cell_count++;
                        } );

                        var missing_cells = header_count - cell_count;
                        for ( var i = 0; i < missing_cells; i++ ) { #>
                            <td style="display:none;"></td>
                        <# } #>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php
    }
}
