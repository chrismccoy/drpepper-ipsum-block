/**
 * Dr Pepper Ipsum Plugin
 * API Client and Block Registration
 */

/**
 * API Client
 */

(function (window) {
  'use strict';

  var apiFetch = window.wp.apiFetch;

  /**
   * API Client for Dr Pepper Ipsum.
   */
  var DrPepperIpsumAPI = {
    /**
     * Generate Dr Pepper ipsum text.
     */
    generate: function (params) {
      var query = [
        'paragraphs=' + encodeURIComponent(params.paragraphs),
        'refresh=' + (params.refresh ? '1' : '0'),
      ].join('&');

      return apiFetch({
        path: '/drpepper-ipsum/v1/generate?' + query,
        method: 'GET',
      }).then(function (response) {
        if (!response.success) {
          throw new Error('API request failed');
        }
        return response.data;
      });
    },
  };

  window.DrPepperIpsumAPI = DrPepperIpsumAPI;
})(window);

/**
 * Block
 */

(function (wp) {
  'use strict';

  // WordPress dependencies
  var registerBlockType = wp.blocks.registerBlockType;
  var createBlock = wp.blocks.createBlock;

  var el = wp.element.createElement;
  var useState = wp.element.useState;

  var InspectorControls = wp.blockEditor.InspectorControls;
  var useBlockProps = wp.blockEditor.useBlockProps;
  var useInnerBlocksProps = wp.blockEditor.useInnerBlocksProps;

  var useSelect = wp.data.useSelect;
  var useDispatch = wp.data.useDispatch;

  var PanelBody = wp.components.PanelBody;
  var RangeControl = wp.components.RangeControl;
  var Button = wp.components.Button;
  var Spinner = wp.components.Spinner;
  var Placeholder = wp.components.Placeholder;
  var Notice = wp.components.Notice;

  var __ = wp.i18n.__;

  // Get API client from global scope
  var DrPepperIpsumAPI = window.DrPepperIpsumAPI;

  /**
   * Constants
   */
  var LIMITS = {
    MIN_PARAGRAPHS: 1,
    MAX_PARAGRAPHS: 10,
  };

  var CONTENT_CLASS = 'drpepper-ipsum-content';
  var BLOCK_CLASS = 'wp-block-drpepper-ipsum-generator';

  /**
   * Escape HTML special characters in a string.
   */
  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  /**
   * Convert a paragraphs array into core/paragraph blocks.
   */
  function paragraphsToBlocks(paragraphs) {
    if (!Array.isArray(paragraphs)) {
      return [];
    }

    return paragraphs.map(function (para) {
      return createBlock('core/paragraph', { content: escapeHtml(para) });
    });
  }

  /**
   * Block Icon Component (soda bottle).
   */
  function BlockIcon() {
    return el(
      'svg',
      {
        width: 24,
        height: 24,
        viewBox: '0 0 24 24',
        xmlns: 'http://www.w3.org/2000/svg',
      },
      el('path', {
        d:
          'M10 2h4v3c0 1 2 2.5 2 5v10a2 2 0 0 1-2 2h-4a2 2 0 0 1-2-2V10c0-2.5 2-4 2-5V2z',
        fill: 'currentColor',
      }),
      el('rect', {
        x: 8.5,
        y: 12,
        width: 7,
        height: 5,
        rx: 0.5,
        fill: '#fff',
      })
    );
  }

  /**
   * Settings Panel Component.
   */
  function SettingsPanel(props) {
    var attributes = props.attributes;
    var setAttributes = props.setAttributes;
    var onGenerate = props.onGenerate;
    var isLoading = props.isLoading;
    var hasContent = props.hasContent;

    return el(
      InspectorControls,
      null,
      el(
        PanelBody,
        {
          title: __('Settings', 'drpepper-ipsum'),
          initialOpen: true,
        },
        el(RangeControl, {
          label: __('Number of Paragraphs', 'drpepper-ipsum'),
          value: attributes.paragraphs,
          onChange: function (value) {
            setAttributes({ paragraphs: value });
          },
          min: LIMITS.MIN_PARAGRAPHS,
          max: LIMITS.MAX_PARAGRAPHS,
        }),
        el(
          Button,
          {
            variant: hasContent ? 'secondary' : 'primary',
            onClick: onGenerate,
            disabled: isLoading,
            isDestructive: hasContent,
            className: 'drpepper-ipsum-generate-button',
          },
          isLoading
            ? __('Generating...', 'drpepper-ipsum')
            : hasContent
              ? __('Regenerate (Replaces Content)', 'drpepper-ipsum')
              : __('Generate Dr Pepper Ipsum', 'drpepper-ipsum')
        )
      )
    );
  }

  /**
   * Empty State Component.
   */
  function EmptyState(props) {
    return el(
      Placeholder,
      {
        icon: el(BlockIcon),
        label: __('Dr Pepper Ipsum', 'drpepper-ipsum'),
        instructions: __(
          'Generate Dr Pepper flavored lorem ipsum placeholder text. Choose the number of paragraphs in the sidebar and click Generate.',
          'drpepper-ipsum'
        ),
      },
      el(
        Button,
        {
          variant: 'primary',
          onClick: props.onGenerate,
          disabled: props.isLoading,
        },
        props.isLoading
          ? __('Generating...', 'drpepper-ipsum')
          : __('Generate Dr Pepper Ipsum', 'drpepper-ipsum')
      )
    );
  }

  /**
   * Loading State Component.
   */
  function LoadingState() {
    return el(
      'div',
      { className: 'drpepper-ipsum-loading' },
      el(Spinner),
      el('p', null, __('Pouring a cold one...', 'drpepper-ipsum'))
    );
  }

  /**
   * Footer shown under the generated paragraphs.
   */
  function ContentFooter(props) {
    var attributes = props.attributes;

    var paragraphsLabel =
      attributes.paragraphs === 1
        ? __('1 paragraph', 'drpepper-ipsum')
        : attributes.paragraphs + ' ' + __('paragraphs', 'drpepper-ipsum');

    return el(
      'div',
      {
        style: {
          marginTop: '15px',
          paddingTop: '15px',
          borderTop: '1px dashed #ccc',
          display: 'flex',
          gap: '10px',
          alignItems: 'center',
          flexWrap: 'wrap',
        },
      },
      el(
        Button,
        {
          variant: 'secondary',
          onClick: props.onGenerate,
          disabled: props.isLoading,
          isSmall: true,
          isDestructive: true,
        },
        __('Regenerate', 'drpepper-ipsum')
      ),
      el(
        'span',
        {
          style: {
            fontSize: '12px',
            color: '#757575',
          },
        },
        '🥤 ' + paragraphsLabel
      ),
      el(
        'span',
        {
          style: {
            fontSize: '11px',
            color: '#999',
            fontStyle: 'italic',
            marginLeft: 'auto',
          },
        },
        __('Click text to edit', 'drpepper-ipsum')
      )
    );
  }

  /**
   * Edit Component.
   */
  function DrPepperIpsumEdit(props) {
    var attributes = props.attributes;
    var setAttributes = props.setAttributes;
    var clientId = props.clientId;

    var loadingState = useState(false);
    var isLoading = loadingState[0];
    var setIsLoading = loadingState[1];

    var errorState = useState(null);
    var error = errorState[0];
    var setError = errorState[1];

    var hasContent = useSelect(
      function (select) {
        return select('core/block-editor').getBlockCount(clientId) > 0;
      },
      [clientId]
    );

    var replaceInnerBlocks = useDispatch('core/block-editor')
      .replaceInnerBlocks;

    var blockProps = useBlockProps({ className: BLOCK_CLASS });
    var innerBlocksProps = useInnerBlocksProps(
      { className: CONTENT_CLASS },
      { templateLock: false }
    );

    /**
     * Handle generation.
     */
    function handleGenerate() {
      setIsLoading(true);
      setError(null);

      DrPepperIpsumAPI.generate({
        paragraphs: attributes.paragraphs,
        refresh: hasContent,
      })
        .then(function (paragraphs) {
          replaceInnerBlocks(clientId, paragraphsToBlocks(paragraphs), false);
          setIsLoading(false);
        })
        .catch(function (err) {
          setError(
            err.message || __('Unknown error occurred', 'drpepper-ipsum')
          );
          setIsLoading(false);
        });
    }

    var body;

    if (isLoading) {
      body = el(LoadingState);
    } else if (!hasContent) {
      body = el(EmptyState, {
        onGenerate: handleGenerate,
        isLoading: isLoading,
      });
    } else {
      body = [
        el('div', Object.assign({ key: 'content' }, innerBlocksProps)),
        el(ContentFooter, {
          key: 'footer',
          attributes: attributes,
          onGenerate: handleGenerate,
          isLoading: isLoading,
        }),
      ];
    }

    return el(
      'div',
      blockProps,
      el(SettingsPanel, {
        attributes: attributes,
        setAttributes: setAttributes,
        onGenerate: handleGenerate,
        isLoading: isLoading,
        hasContent: hasContent,
      }),
      error &&
        el(Notice, {
          status: 'error',
          isDismissible: true,
          onRemove: function () {
            setError(null);
          },
          children: __('Error: ', 'drpepper-ipsum') + error,
        }),
      body
    );
  }

  /**
   * Save Component.
   */
  function DrPepperIpsumSave() {
    var blockProps = useBlockProps.save({ className: BLOCK_CLASS });
    var innerBlocksProps = useInnerBlocksProps.save({
      className: CONTENT_CLASS,
    });

    return el('div', blockProps, el('div', innerBlocksProps));
  }

  /**
   * Register Block. Metadata comes from block.json.
   */
  registerBlockType('drpepper-ipsum/generator', {
    icon: el(BlockIcon),
    example: {
      innerBlocks: [
        {
          name: 'core/paragraph',
          attributes: {
            content:
              'Dr Pepper lorem ipsum. Cherry fizz 23-flavors dublin secret-recipe pop aliqua berry glass maroon fizzy.',
          },
        },
        {
          name: 'core/paragraph',
          attributes: {
            content:
              'Slushie ice-cold thirst fountain be-a-pepper authentic pepper-pack secret-recipe.',
          },
        },
      ],
    },
    edit: DrPepperIpsumEdit,
    save: DrPepperIpsumSave,
  });
})(window.wp);
