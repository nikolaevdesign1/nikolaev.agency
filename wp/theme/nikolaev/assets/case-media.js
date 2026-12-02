(function () {
  var sections = ["statement", "about", "problem", "results"];
  var placeOf = { statement: "statement", about: "about", problem: "content", results: "results" };

  function emptyItem(kind) {
    return { type: kind || "image", src: "", alt: "" };
  }

  function asItem(media) {
    if (!media || !media.src) return emptyItem("image");
    return { type: media.type === "video" ? "video" : "image", src: media.src, alt: media.alt || "", poster: media.poster || "" };
  }

  function rowsFrom(block) {
    if (!block || typeof block !== "object") return null;
    if (block.type === "rows" && Array.isArray(block.rows)) {
      return block.rows.map(function (row) {
        return { items: (row.items || []).slice(0, 3).map(asItem) };
      });
    }
    if (block.type === "media" && block.media) return [{ items: [asItem(block.media)] }];
    if (block.type === "media2" && Array.isArray(block.items)) return [{ items: block.items.slice(0, 2).map(asItem) }];
    if (block.type === "media3" && Array.isArray(block.items)) {
      return [{ items: [asItem(block.items[0])] }, { items: block.items.slice(1, 3).map(asItem) }];
    }
    if (block.type === "media4" && Array.isArray(block.items)) {
      return [{ items: block.items.slice(0, 2).map(asItem) }, { items: block.items.slice(2, 4).map(asItem) }];
    }
    return null;
  }

  function sectionOf(block) {
    if (block.place === "statement") return "statement";
    if (block.place === "about") return "about";
    if (block.place === "results") return "results";
    return "problem";
  }

  function readBlocks() {
    var field = document.getElementById("nk_blocks");
    if (!field || !field.value.trim()) return [];
    try {
      var parsed = JSON.parse(field.value);
      return Array.isArray(parsed) ? parsed : [];
    } catch (error) {
      return [];
    }
  }

  var state = { statement: [], about: [], problem: [], results: [] };
  var kept = [];
  readBlocks().forEach(function (block) {
    var rows = rowsFrom(block);
    if (!rows) {
      if (block.type === "text" || block.type === "credits") kept.push(block);
      return;
    }
    var key = sectionOf(block);
    rows.forEach(function (row) {
      if (state[key].length < 2 && row.items.length) state[key].push({ items: row.items });
    });
  });

  function writeBlocks() {
    var field = document.getElementById("nk_blocks");
    if (!field) return;
    var next = [];
    sections.forEach(function (key) {
      var rows = state[key]
        .map(function (row) {
          return { items: row.items.filter(function (item) { return item.src; }).slice(0, 3) };
        })
        .filter(function (row) { return row.items.length; })
        .slice(0, 2);
      if (rows.length) next.push({ type: "rows", place: placeOf[key], rows: rows });
    });
    field.value = JSON.stringify(next.concat(kept));
  }

  function pick(kind, onChoose) {
    var frame = wp.media({
      title: kind === "video" ? "Add a video" : "Add an image",
      library: { type: kind === "video" ? "video" : "image" },
      button: { text: "Add" },
      multiple: false,
    });
    frame.on("select", function () {
      var file = frame.state().get("selection").first().toJSON();
      onChoose({
        type: kind === "video" || (file.mime && file.mime.indexOf("video/") === 0) ? "video" : "image",
        src: file.url,
        alt: file.alt || file.title || "",
        poster: file.image && file.image.src ? file.image.src : "",
      });
    });
    frame.open();
  }

  function preview(item) {
    if (!item.src) return "";
    if (item.type === "video") return '<video src="' + item.src + '" muted></video>';
    return '<img src="' + item.src + '" alt="">';
  }

  function renderGallery(key) {
    var root = document.querySelector('.nk-gallery[data-section="' + key + '"] .nk-rows');
    if (!root) return;
    root.innerHTML = "";
    state[key].forEach(function (row, rowIndex) {
      var wrap = document.createElement("div");
      wrap.className = "nk-row";
      var count = Math.min(3, Math.max(1, row.items.length));
      row.items = row.items.slice(0, count);
      while (row.items.length < count) row.items.push(emptyItem("image"));

      var bar = document.createElement("div");
      bar.className = "nk-bar";
      var label = document.createElement("strong");
      label.textContent = "Row " + (rowIndex + 1);
      bar.appendChild(label);
      [1, 2, 3].forEach(function (n) {
        var button = document.createElement("button");
        button.type = "button";
        button.className = "button" + (n === count ? " is-active" : "");
        button.textContent = String(n);
        button.addEventListener("click", function () {
          row.items = row.items.slice(0, n);
          while (row.items.length < n) row.items.push(emptyItem("image"));
          renderGallery(key);
          writeBlocks();
        });
        bar.appendChild(button);
      });
      var removeRow = document.createElement("button");
      removeRow.type = "button";
      removeRow.className = "button";
      removeRow.textContent = "Remove row";
      removeRow.addEventListener("click", function () {
        state[key].splice(rowIndex, 1);
        renderGallery(key);
        writeBlocks();
      });
      bar.appendChild(removeRow);
      wrap.appendChild(bar);

      var slots = document.createElement("div");
      slots.className = "nk-slots";
      row.items.forEach(function (item, itemIndex) {
        var slot = document.createElement("div");
        slot.className = "nk-slot";
        slot.innerHTML = preview(item);
        var kinds = document.createElement("div");
        kinds.className = "nk-bar";
        ["image", "video"].forEach(function (kind) {
          var button = document.createElement("button");
          button.type = "button";
          button.className = "button nk-kind" + (item.type === kind ? " is-active" : "");
          button.textContent = kind === "image" ? "Image" : "Video";
          button.addEventListener("click", function () {
            item.type = kind;
            if (item.src) {
              item.src = "";
            }
            renderGallery(key);
            writeBlocks();
          });
          kinds.appendChild(button);
        });
        var add = document.createElement("button");
        add.type = "button";
        add.className = "button button-primary";
        add.textContent = "Add";
        add.addEventListener("click", function () {
          pick(item.type, function (file) {
            row.items[itemIndex] = file;
            renderGallery(key);
            writeBlocks();
          });
        });
        var remove = document.createElement("button");
        remove.type = "button";
        remove.className = "button";
        remove.textContent = "Remove";
        remove.addEventListener("click", function () {
          row.items[itemIndex] = emptyItem(item.type);
          renderGallery(key);
          writeBlocks();
        });
        kinds.appendChild(add);
        kinds.appendChild(remove);
        slot.appendChild(kinds);
        slots.appendChild(slot);
      });
      wrap.appendChild(slots);
      root.appendChild(wrap);
    });
    var addRow = root.parentNode.querySelector(".nk-add-row");
    if (addRow) addRow.disabled = state[key].length >= 2;
  }

  sections.forEach(function (key) {
    var box = document.querySelector('.nk-gallery[data-section="' + key + '"]');
    if (!box) return;
    box.querySelector(".nk-add-row").addEventListener("click", function () {
      if (state[key].length >= 2) return;
      state[key].push({ items: [emptyItem("image")] });
      renderGallery(key);
      writeBlocks();
    });
    renderGallery(key);
  });

  var cover = document.getElementById("nk-cover");
  if (cover) {
    var coverInput = document.getElementById("nk_cover");
    var videoInput = document.getElementById("nk_video");
    var kind = videoInput.value ? "video" : "image";
    function paintCover() {
      cover.querySelectorAll(".nk-kind").forEach(function (button) {
        button.classList.toggle("is-active", button.getAttribute("data-kind") === kind);
      });
      var src = kind === "video" ? videoInput.value : coverInput.value;
      var box = cover.querySelector(".nk-preview");
      box.innerHTML = src ? (kind === "video" ? '<video src="' + src + '" muted style="max-width:240px"></video>' : '<img src="' + src + '" alt="" style="max-width:240px">') : "";
    }
    cover.querySelectorAll(".nk-kind").forEach(function (button) {
      button.addEventListener("click", function () {
        kind = button.getAttribute("data-kind");
        paintCover();
      });
    });
    cover.querySelector(".nk-add").addEventListener("click", function () {
      pick(kind, function (file) {
        if (file.type === "video") {
          videoInput.value = file.src;
          kind = "video";
        } else {
          coverInput.value = file.src;
          videoInput.value = "";
          kind = "image";
        }
        paintCover();
      });
    });
    cover.querySelector(".nk-remove").addEventListener("click", function () {
      if (kind === "video") videoInput.value = "";
      else coverInput.value = "";
      paintCover();
    });
    paintCover();
  }

  var form = document.getElementById("post");
  if (form) form.addEventListener("submit", writeBlocks);
  writeBlocks();
})();
