(function ($) {
  var list = $("#the-list");
  if (!list.length || !window.nkProjectOrder) return;

  list.sortable({
    items: "> tr",
    axis: "y",
    handle: ".nk-drag",
    helper: function (event, row) {
      var cells = row.children();
      var helper = row.clone();
      helper.children().each(function (index) {
        $(this).width(cells.eq(index).width());
      });
      return helper;
    },
    update: function () {
      var ids = list
        .children("tr")
        .map(function () {
          return parseInt(String(this.id).replace("post-", ""), 10);
        })
        .get()
        .filter(Boolean);
      $.post(window.ajaxurl, {
        action: "nk_project_order",
        nonce: window.nkProjectOrder.nonce,
        ids: ids,
      });
    },
  });
})(jQuery);
