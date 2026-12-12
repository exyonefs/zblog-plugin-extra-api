$(function() {
  // console.log(ajaxurl);
  $.fn.flash = function(a) {
    $(this).animate(
      {
        opacity: "toggle",
      },
      500,
      function() {
        "none" == $(this).css("display") && $(this).flash(0);
      },
    ),
    a > 1 && $(this).flash(a - 1);
  };
  zbp.plugin.on("comment.got", "extraApiFeedCenter", function(
    formData,
    data,
    textStatus,
    jqXhr,
  ) {
    $("a[href^='#cmt']:not(.cmt-view,.cmt-unlock)").addClass("js-return");
  });
  $("a[href^='#cmt']:not(.cmt-view,.cmt-unlock)").addClass("js-return");
  let $comments = $("#AjaxCommentBegin").parent();
  // $(".js-return").click(function() {});
  $comments.on("click", ".js-return", function() {
    let $cmt = $($(this).attr("href"));
    $cmt.find(".cmt-tips").flash(2);
    return false;
  });
  // $(".cmt-view").click(function() {});
  $comments.on("click", ".cmt-view,.cmt-unlock", function() {
    // console.log(href);
    let cmtID = $(this).attr("href").replace("#cmt", "");
    let obj = { cmtID };
    // console.log(obj);
    // return;
    let $cmt = $($(this).attr("href"));
    let selector = $(this).attr("class");
    fnAjax("exyone_extra_api_feed_center", obj, function(data) {
      // console.log(data);
      if (selector === "cmt-unlock") {
        const cmtURL = data.HomePage.replace(/https?:\/\//g, "");
        const $tips = $(
          "<a target=\"_blank\" title=\"查看RSS地址并订阅\">查看RSS地址并订阅即可解除屏蔽</a>",
        );
        $tips.attr("href", data.Feed + fnEnURL({ cmtURL }));
        // $tips.text("订阅并认领");
        $cmt.find(".cmt-tips").html($tips);
        return;
      }
      $cmt
        .find(".cmt-url,.cmt-unlock,.cmt-view")
        .animate(
          {
            opacity: 0,
          },
          377,
          function() {
            $cmt.find(".cmt-url").html(data.HomePage);
            $cmt
              .find(".js-return")
              .removeClass("js-return")
              .attr("title", data.Name)
              .attr("href", data.HomePage);
            $cmt.find(".cmt-view").remove();
          },
        )
        .delay(37)
        .animate({
          opacity: 1,
        });
    });
    return false;
  });
  // $comments.on("click", ".cmt-unlock", function() {
  //   let cmtID = $(this)
  //     .attr("href")
  //     .replace("#cmt", "cmtID=");
  //   let $cmt = $($(this).attr("href"));
  //   let selector = $(this).attr("class");
  // });

  function fnAjax(src, q = null, fnback) {
    let objRlt;
    // console.log(ajaxurl + src + "&" + fnEnURL(q));
    // return;
    $.getJSON(ajaxurl + src + fnEnURL(q), function(data) {
      if (data) {
        objRlt = data;
        fnback(objRlt.data);
      }
    });
  }
  // obj 转URL参数，返回值已带&
  function fnEnURL(param, key, encode) {
    if (param == null) return "";
    var paramStr = "";
    var t = typeof param;
    if (t == "string" || t == "number" || t == "boolean") {
      paramStr +=
        "&" +
        key +
        "=" +
        (encode == null || encode ? encodeURIComponent(param) : param);
    } else {
      for (var i in param) {
        var k =
          key == null
            ? i
            : key + (param instanceof Array ? "[" + i + "]" : "." + i);
        paramStr += fnEnURL(param[i], k, encode);
      }
    }
    return paramStr;
  }

  zbp.plugin.on("comment.post.success", "extraApiFeedCenter", function(
    formData,
    data,
    textStatus,
    jqXhr,
  ) {
    if (data.err.code !== 0) {
      return;
    }
    let $cmttips = $(".js-return.cmt" + data.data.ID).parent();
    $cmttips.flash(2);
    // $cmt.find("a").css({color:"#ff69b4"});
  });
});
