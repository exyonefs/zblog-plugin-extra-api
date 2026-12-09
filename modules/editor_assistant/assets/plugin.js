(function ($) {
  'use strict';

  var config = window.ExtraApiEditorAssistantConfig || {};
  var autoAlias = isEnabled(config.auto_alias);
  var reorderEditor = isEnabled(config.reorder_editor);

  function isEnabled(value) {
    return value !== false && value !== 0 && value !== '0' &&
      value !== 'off' && value !== 'close';
  }

  // localStorage 封装
  var lsObj = {
    setItem: function (key, value) {
      localStorage.setItem(key, JSON.stringify(value));
    },
    getItem: function (key, def) {
      if (def === undefined) {
        def = '';
      }
      var item = localStorage.getItem(key);
      if (item) {
        return JSON.parse(item);
      }
      return def;
    }
  };

  // 自动插入摘要分隔符
  function fnEdtMore() {
    var strMore;
    if (typeof window.EDITORMD === 'object') {
      strMore = 'xn<!--more-->xf';
    } else {
      strMore = '<hr class="more" />';
    }
    if (typeof window.editor_api === 'undefined') {
      return;
    }
    window.editor_api.editor.content.insert(strMore);
    var oBody = window.editor_api.editor.content.get();
    oBody = oBody.replace(/[\r\n]*xn<!--more-->xf[\r\n]*/, '\n\n<!--more-->\n\n');
    window.editor_api.editor.content.put(oBody);
    window.editor_api.editor.intro.put('');
  }

  // 别名占位符渲染工具
  function pad2(value) {
    return ('0' + value.toString()).slice(-2);
  }

  function randomString(length) {
    var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    var out = '';
    for (var i = 0; i < length; i++) {
      out += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return out;
  }

  function clampLength(value, fallback) {
    var n = parseInt(value, 10);
    if (isNaN(n)) {
      n = fallback;
    }
    return Math.min(128, Math.max(1, n));
  }

  function sanitizeAlias(value) {
    return String(value)
      .toLowerCase()
      .replace(/[\s\/\\]+/g, '-')
      .replace(/[^\w\u4e00-\u9fa5-]+/g, '-')
      .replace(/-+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  function renderAlias(format) {
    var date = new Date();
    var randomLength = clampLength(config.random_length, 12);
    var tokens = {
      Y: date.getFullYear().toString(),
      y: pad2(date.getFullYear() % 100),
      m: pad2(date.getMonth() + 1),
      d: pad2(date.getDate()),
      timestamp: Math.floor(Date.now() / 1000).toString(),
      uniqid: Date.now().toString(36) + Math.random().toString(36).slice(2),
      'str-random': randomString(randomLength),
      uid: (config.uid === undefined ? 0 : config.uid).toString()
    };
    return (format || '{Y}{m}{d}{timestamp}').replace(/\{([A-Za-z0-9_-]+)\}/g, function (match, key) {
      if (tokens[key] !== undefined) {
        return tokens[key];
      }
      var randomMatch = /^str-random-(\d+)$/.exec(key);
      if (randomMatch) {
        return randomString(clampLength(randomMatch[1], randomLength));
      }
      return match;
    });
  }

  // 自动别名：按用户模板渲染，localStorage 当日去重
  function fnAutoAlias() {
    var form = document.forms['edit'];
    if (!form || !form.edtAlias || form.edtAlias.value.trim() !== '') {
      return;
    }

    var date = new Date();
    var dayKey = date.getFullYear().toString() + pad2(date.getMonth() + 1) + pad2(date.getDate());
    var format = config.alias_format || '{Y}{m}{d}{timestamp}';
    var lstDay = lsObj.getItem('lstDay', '0');
    var listUsed = lsObj.getItem('listUsed', []);
    if (!Array.isArray(listUsed)) {
      listUsed = [];
    }
    if (lstDay !== dayKey) {
      lstDay = dayKey;
      listUsed = [];
    }

    var alias = '';
    for (var i = 0; i < 20; i++) {
      alias = sanitizeAlias(renderAlias(format));
      if (alias !== '' && listUsed.indexOf(alias) === -1) {
        break;
      }
      alias = '';
    }
    if (alias === '') {
      alias = sanitizeAlias(renderAlias(format));
    }
    if (alias === '') {
      return;
    }

    listUsed.push(alias);
    lsObj.setItem('lstDay', lstDay);
    lsObj.setItem('listUsed', listUsed);
    form.edtAlias.value = alias;
  }

  // 移动别名和 tags 文本框位置
  function fnMove() {
    $('#edtTitle').unwrap();
    $('#alias').appendTo('#divEditTitle').removeClass('editmod2');
    $('#tags,#ulTag').appendTo('#divEditTitle').removeClass('editmod2');
  }

  $(function () {
    if (autoAlias) {
      var aliasLink = $('<a href="javascript:;" class="extra-api-auto-alias"> 「生成别名」</a>');
      $('#edtAlias').after(aliasLink);
      aliasLink.on('click', function (event) {
        event.preventDefault();
        fnAutoAlias();
      });
    }

    if ($('.edt-more').length === 0) {
      var moreLink = $('<a href="javascript:;" data-plugin="extra-api-editor-assistant" ' +
        'title="插入摘要分隔符" class="edt-more">「摘要分隔」</a>');
      $('#msg').after(moreLink);
      moreLink.on('click', function (event) {
        event.preventDefault();
        fnEdtMore();
      });
    }

    if (reorderEditor && window.__ADMIN_JS_CONFIG_URL__ === undefined) {
      fnMove();
    }

    if (autoAlias) {
      fnAutoAlias();
    }
  });
})(jQuery);
