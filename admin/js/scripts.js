(function ($) {
  'use strict';

  const selectors = {
    attachmentId: 'input[name="' + sua_obj.input_name + '"]',
    attachmentAvatar: '.sua-attachment-avatar',
    attachmentDesc: '#sua-attachment-description',
    buttonAdd: '#btn-media-add',
    buttonRemove: '#btn-media-remove'
  };

  const elements = {
    attachmentId: $(selectors.attachmentId),
    attachmentAvatar: $(selectors.attachmentAvatar),
    attachmentDesc: $(selectors.attachmentDesc),
    buttonAdd: $(selectors.buttonAdd),
    buttonRemove: $(selectors.buttonRemove)
  };

  const preferredSizes = ['thumbnail', 'medium', 'large', 'full'];
  const defaultAvatarSrc = sua_obj.default_avatar_src || '';
  const defaultAvatarSrcSet = sua_obj.default_avatar_srcset || '';

  function updateAttachment(attachmentSrc, attachmentSrcSet, attachmentId) {
    const src = attachmentSrc || defaultAvatarSrc;
    const srcSet = attachmentSrcSet || defaultAvatarSrcSet;
    const resolvedId = attachmentId === undefined || attachmentId === null ? '' : parseInt(attachmentId, 10);

    if (!elements.attachmentAvatar.length) {
      return;
    }

    elements.attachmentAvatar.attr({
      src: src,
      srcset: srcSet
    });

    if (elements.attachmentId.length) {
      elements.attachmentId.val(resolvedId);
    }

    const hasCustomAvatar = !!resolvedId || !!src && src !== defaultAvatarSrc;

    elements.attachmentDesc.toggleClass('hidden', hasCustomAvatar);
    elements.buttonRemove.toggleClass('hidden', !hasCustomAvatar);
  }

  function getBestAttachmentUrl(attachment) {
    if (!attachment || !attachment.url) {
      return defaultAvatarSrc;
    }

    const sizes = attachment.sizes || {};

    for (let i = 0; i < preferredSizes.length; i++) {
      const size = preferredSizes[i];

      if (sizes[size] && sizes[size].url) {
        return sizes[size].url;
      }
    }

    return attachment.url;
  }

  let mediaFrame = null;

  // Lazily create a single media frame, limited to images and without multiple selection.
  function getMediaFrame() {
    if (mediaFrame) {
      return mediaFrame;
    }

    mediaFrame = wp.media({
      title: sua_obj.media_title || 'Select profile picture',
      button: { text: sua_obj.media_button || 'Use as profile picture' },
      library: { type: 'image' },
      multiple: false
    });

    mediaFrame.on('select', function () {
      const attachment = mediaFrame.state().get('selection').first();

      if (!attachment) {
        return;
      }

      const data = attachment.toJSON();
      const attachmentUrl = getBestAttachmentUrl(data);

      updateAttachment(attachmentUrl, attachmentUrl, data.id);
    });

    return mediaFrame;
  }

  $(function () {
    if (!window.wp || !wp.media) {
      return;
    }

    $(document)
      .on('click', selectors.buttonAdd, function (event) {
        event.preventDefault();
        getMediaFrame().open();
      })
      .on('click', selectors.buttonRemove, function (event) {
        event.preventDefault();
        updateAttachment(defaultAvatarSrc, defaultAvatarSrcSet, '');
      })
      .on('click', selectors.attachmentAvatar, function (event) {
        event.preventDefault();
        elements.buttonAdd.trigger('click');
      });
  });
})(jQuery);
