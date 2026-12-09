$(function() {
  let hash = window.location.hash;
  if (hash) {
    // url 解码
    hash = decodeURIComponent(hash);
    // 填入搜索框
    $("#search input").val(hash.substring(1));
  }
});
