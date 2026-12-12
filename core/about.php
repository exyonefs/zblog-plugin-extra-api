<?php
/**
 * Extra API 统一关于组件
 * 取代原 cmt2rss/about.php 与 mz_AutoAlias/about.php 的重复实现。
 */

function exyone_extra_api_about_render()
{
    static $rendered = false;
    if ($rendered) {
        return;
    }
    $rendered = true;
    ?>
    <style type="text/css">
    #exyone-extra-api-about-btn{position:fixed;right:16px;bottom:16px;z-index:99999;padding:8px 16px;background:#fff;color:#1f2933;border:1px solid #e5e7eb;border-radius:4px;box-shadow:0 1px 2px rgba(31,41,51,.05);font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;font-size:12px;font-weight:500;letter-spacing:.06em;line-height:1.4;cursor:pointer;transition:border-color 200ms,color 200ms}
    #exyone-extra-api-about-btn:hover{border-color:#2a7ae2;color:#2a7ae2}
    #exyone-extra-api-about-btn:focus-visible{outline:2px solid #2a7ae2;outline-offset:2px}
    #exyone-extra-api-about-panel{position:fixed;right:16px;bottom:60px;z-index:99999;width:300px;padding:24px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;box-shadow:0 1px 2px rgba(31,41,51,.05);display:none;font-family:Georgia,"Songti SC",serif;font-size:13px;line-height:1.75;color:#1f2933}
    #exyone-extra-api-about-panel h4{margin:0 0 8px;font-family:Georgia,"Songti SC",serif;font-size:21px;font-weight:600;line-height:1.35;color:#1f2933}
    #exyone-extra-api-about-panel a{color:#2a7ae2;text-decoration:none}
    #exyone-extra-api-about-panel a:hover{text-decoration:underline}
    #exyone-extra-api-about-note{margin-top:8px;font-family:Inter,system-ui,sans-serif;font-size:12px;letter-spacing:.06em;color:#6b7280}
    </style>
    <button type="button" id="exyone-extra-api-about-btn">关于</button>
    <div id="exyone-extra-api-about-panel">
      <h4>Extra API 全能工具箱</h4>
      <div>单一内核 + 能力域模块的 Z-BlogPHP 超级工具箱。整合数据库、文件、Feed、站点地图、内容排版、缩略图、头像与 ID 回收等能力。</div>
      <div id="exyone-extra-api-about-note">原插件功能完整迁移，配置统一由 exyone_extra_api 管理。</div>
    </div>
    <script type="text/javascript">
    (function(){
      var btn=document.getElementById('exyone-extra-api-about-btn');
      var panel=document.getElementById('exyone-extra-api-about-panel');
      if(!btn||!panel){return;}
      btn.onclick=function(){panel.style.display=panel.style.display==='block'?'none':'block';};
    })();
    </script>
    <?php
}
