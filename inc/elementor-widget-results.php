<?php
/**
 * Elementor widget: My Quiz Results.
 *
 * @package Toolkit_For_LearnDash_LMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Shows the logged-in learner their recent quiz attempts.
 */
class TKFLLD_Elementor_Results_Widget extends Widget_Base {

	public function get_name() {
		return 'tkflld-my-quiz-results';
	}

	public function get_title() {
		return esc_html__( 'My Quiz Results', 'toolkit-for-learndash-lms' );
	}

	public function get_icon() {
		return 'eicon-table';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'learndash', 'quiz', 'results', 'score', 'lms' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => esc_html__( 'Content', 'toolkit-for-learndash-lms' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'   => esc_html__( 'Attempts to show', 'toolkit-for-learndash-lms' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 50,
				'default' => 10,
			)
		);

		$this->add_control(
			'show_pass',
			array(
				'label'        => esc_html__( 'Show pass / fail column', 'toolkit-for-learndash-lms' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Table', 'toolkit-for-learndash-lms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .tkflld-results',
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text colour', 'toolkit-for-learndash-lms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .tkflld-results' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'pass_color',
			array(
				'label'     => esc_html__( 'Passed colour', 'toolkit-for-learndash-lms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .tkflld-pass' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'fail_color',
			array(
				'label'     => esc_html__( 'Not passed colour', 'toolkit-for-learndash-lms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .tkflld-fail' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'border_color',
			array(
				'label'     => esc_html__( 'Row border colour', 'toolkit-for-learndash-lms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .tkflld-results th, {{WRAPPER}} .tkflld-results td' => 'border-bottom-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		// Output is escaped inside tkflld_render_my_results().
		echo tkflld_render_my_results( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'limit'     => isset( $settings['limit'] ) ? absint( $settings['limit'] ) : 10,
				'show_pass' => ( isset( $settings['show_pass'] ) && 'yes' === $settings['show_pass'] ) ? 'yes' : 'no',
			)
		);
	}
}
