/* ------------------------------------------------------------------
   Bright Cloud Studio's Modal Gallery — Comparison style

   Builds a multi-phase comparison slider from the slide data the module
   emits into the page. Order matters: the first slide is the base layer
   (always fully visible on the right); each later slide stacks on top of
   it and is revealed from the left as the handles are dragged.

   Every gallery on the page is initialised independently, so several
   comparison modules can live in the same layout.
------------------------------------------------------------------ */
(function () {
    'use strict';

    var HANDLE_GAP_PX = 4;       // px kept between adjacent handles; matches the
                                 // handle width, so a pushed stack sits flush
    var HANDLE_GAP_FALLBACK = 0.4;  // % fallback before the slider has been measured
    var HOTSPOT_PREFIX = '';     // Prefix on the hotspot badges (empty: 1, 2, …)
    var KEY_STEP = 1;            // % a handle moves per arrow key (× 10 with Shift)
    var LABEL_MIN_WIDTH = 110;   // px of visible strip needed before a title shows
    var DRAG_Z_BASE = 50;        // resting z-index of the first handle
    var DRAG_Z_ACTIVE = 90;      // z-index of the handle being dragged (under the modal)

    // Grip glyph: left + right carets, so the handle reads as draggable
    var HANDLE_ARROWS = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"' +
        ' stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<polyline points="10 6 4 12 10 18"></polyline>' +
        '<polyline points="14 6 20 12 14 18"></polyline></svg>';

    var initGallery = function (root) {
        var slider = root.querySelector('.comparison_slider');
        var dataEl = root.querySelector('.comparison_data');

        if (!slider || !dataEl) {
            return;
        }

        var slides;

        try {
            slides = JSON.parse(dataEl.textContent);
        } catch (e) {
            return;
        }

        if (!Array.isArray(slides) || slides.length === 0) {
            return;
        }

        var N = slides.length;

        // Native canvas size: hotspot coordinates are locked to it and the
        // slider keeps its shape at any width.
        var canvasW = parseInt(root.getAttribute('data-canvas-width'), 10) || 800;
        var canvasH = parseInt(root.getAttribute('data-canvas-height'), 10) || 500;

        slider.style.aspectRatio = canvasW + ' / ' + canvasH;

        // The handle gap is held in pixels so stacked handles stay flush at any
        // slider width, instead of opening a percentage-wide strip of the layer
        // underneath. Falls back to a small percentage until the slider has a
        // measurable width.
        var gapPct = function () {
            var w = slider.clientWidth;

            return w ? (HANDLE_GAP_PX / w) * 100 : HANDLE_GAP_FALLBACK;
        };

        // Runtime element references, filled during build
        var slideEls = [];
        var handleEls = [];

        // Starting share of the featured slide, and which end of the slider it
        // sits at. An unset (or out of range) percentage falls back to the even
        // split galleries used before this was configurable.
        var featuredLeft = root.getAttribute('data-featured-side') !== 'right';
        var featuredPct = parseFloat(root.getAttribute('data-featured-percentage'));

        if (!(featuredPct > 0)) {
            featuredPct = 100 / N;
        }

        var initialGap = gapPct();

        featuredPct = Math.min(
            Math.max(featuredPct, initialGap),
            100 - (N - 1) * initialGap
        );

        // Divider positions as percentages, one per gap between slides (N-1
        // total). Whatever the featured slide doesn't take is split evenly
        // between the rest, so each divider sits one share further along.
        // Featuring the left end pushes the first divider out to the featured
        // width; featuring the right end leaves it at one plain share instead.
        var restPct = (100 - featuredPct) / (N - 1);
        var pcts = [];
        var i;

        for (i = 0; i < N - 1; i++) {
            pcts.push(featuredLeft ? featuredPct + (i * restPct) : (i + 1) * restPct);
        }

        /* ----------------------------------------------------------
           MODAL — one reusable overlay per gallery, filled on open
        ---------------------------------------------------------- */
        var overlay = root.querySelector('.comparison_modal_overlay');
        var eyebrowEl = root.querySelector('.comparison_modal_eyebrow');
        var titleEl = root.querySelector('.comparison_modal_title');
        var bodyEl = root.querySelector('.comparison_modal_body');
        var closeEl = root.querySelector('.comparison_modal_close');

        var closeModal = function () {
            if (overlay) {
                overlay.classList.remove('is-open');
            }
        };

        var openModal = function (slideIndex, spotIndex) {
            if (!overlay) {
                return;
            }

            var spot = slides[slideIndex].hotspots[spotIndex];

            // The hotspot's own small title if it has one, otherwise the slide's caption title
            if (eyebrowEl) { eyebrowEl.textContent = spot.eyebrow || slides[slideIndex].title || ''; }
            if (titleEl)   { titleEl.textContent = spot.title || ''; }
            // The hotspot text is rich text from the back end, so it has to
            // be injected as markup rather than as a plain string.
            if (bodyEl)    { bodyEl.innerHTML = spot.body || ''; }

            overlay.classList.add('is-open');

            if (closeEl) {
                closeEl.focus();
            }
        };

        if (overlay) {
            // Close on the X, on a backdrop click, and on Escape
            if (closeEl) {
                closeEl.addEventListener('click', closeModal);
            }

            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeModal();
                }
            });
        }

        /* ----------------------------------------------------------
           LAYOUT — position the handles and clip each layer at its
           divider. The topmost slide (highest index) uses the leftmost
           divider, so the percentages are read in reverse.
        ---------------------------------------------------------- */
        var updateLayers = function () {
            var widths = [];
            var sliderWidth = slider.clientWidth;
            var j;

            // Base layer always spans the full width
            widths[0] = 100;

            for (j = 1; j < N; j++) {
                widths[j] = pcts[N - 1 - j];
            }

            slideEls.forEach(function (layer, index) {
                layer.style.width = widths[index] + '%';

                var label = layer.querySelector('.comparison_label');

                if (!label) {
                    return;
                }

                // Only the sliver between this layer's divider and the one
                // above it is on show; keep the label inside it.
                var covered = (index === N - 1) ? 0 : widths[index + 1];
                var visible = widths[index] - covered;
                var ratio = widths[index] > 0 ? (visible / widths[index] * 100) : 0;

                label.style.maxWidth = 'calc(' + ratio + '% - 2 * var(--cg-label-inset))';
                label.style.display = (sliderWidth * visible / 100) < LABEL_MIN_WIDTH ? 'none' : '';
            });

            handleEls.forEach(function (handle, index) {
                handle.style.left = pcts[index] + '%';
                handle.setAttribute('aria-valuenow', Math.round(pcts[index]));
            });
        };

        // Move a divider to `value`, shoving any divider that is in the way
        // ahead of it rather than stopping against it. Only the dividers that
        // still have to fit beyond this one reserve room, so a handle dragged
        // to an edge takes the whole slider with it.
        //
        // The push is one-way: neighbours are moved out of the path of travel
        // and left there, so dragging back does not drag them home again.
        // pcts stays in ascending order throughout, which the layer widths and
        // the label measurements downstream rely on.
        var pushPct = function (index, value) {
            var gap = gapPct();
            var min = index * gap;
            var max = 100 - (N - 2 - index) * gap;
            var k;

            pcts[index] = Math.min(Math.max(value, min), max);

            for (k = index - 1; k >= 0; k--) {
                pcts[k] = Math.min(pcts[k], pcts[k + 1] - gap);
            }

            for (k = index + 1; k < N - 1; k++) {
                pcts[k] = Math.max(pcts[k], pcts[k - 1] + gap);
            }
        };

        /* ----------------------------------------------------------
           DRAG — move a handle, pushing its neighbours along
        ---------------------------------------------------------- */
        var setupHandle = function (handle, index) {
            var onMove = function (e) {
                var rect = slider.getBoundingClientRect();

                if (!rect.width) {
                    return;
                }

                var offset = Math.min(Math.max(e.clientX - rect.left, 0), rect.width);

                pushPct(index, (offset / rect.width) * 100);
                updateLayers();
            };

            var stopDrag = function (e) {
                handle.classList.remove('is-dragging');
                handle.style.zIndex = DRAG_Z_BASE + index;
                handle.removeEventListener('pointermove', onMove);

                if (handle.hasPointerCapture && handle.hasPointerCapture(e.pointerId)) {
                    handle.releasePointerCapture(e.pointerId);
                }
            };

            handle.addEventListener('pointerdown', function (e) {
                e.preventDefault();
                handle.classList.add('is-dragging');
                // Handles can now sit on top of one another, so the one being
                // held has to paint above the rest of the stack
                handle.style.zIndex = DRAG_Z_ACTIVE;
                handle.setPointerCapture(e.pointerId);
                handle.addEventListener('pointermove', onMove);
            });

            handle.addEventListener('pointerup', stopDrag);
            handle.addEventListener('pointercancel', stopDrag);

            // Keyboard equivalent of dragging
            handle.addEventListener('keydown', function (e) {
                var step = e.shiftKey ? KEY_STEP * 10 : KEY_STEP;

                if (e.key === 'ArrowLeft') {
                    pushPct(index, pcts[index] - step);
                } else if (e.key === 'ArrowRight') {
                    pushPct(index, pcts[index] + step);
                } else {
                    return;
                }

                e.preventDefault();
                updateLayers();
            });
        };

        /* ----------------------------------------------------------
           BUILD — layers, hotspots and handles from the slide data
        ---------------------------------------------------------- */
        slides.forEach(function (slide, j) {
            // Clipping window. Higher index sits on top (narrower, left).
            var layer = document.createElement('div');
            layer.className = 'comparison_slide';
            layer.style.zIndex = j + 1;

            // Coordinate lock keeps the image and hotspots at native size
            var lock = document.createElement('div');
            lock.className = 'comparison_lock';
            lock.style.width = canvasW + 'px';   // replaced by syncSize()

            var img = document.createElement('img');
            img.src = slide.image;
            img.alt = slide.alt || slide.title || '';
            lock.appendChild(img);

            (slide.hotspots || []).forEach(function (spot, k) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'comparison_hotspot';
                btn.style.top = spot.top;
                btn.style.left = spot.left;
                // Numbered by strip from the left, so they read 1, 2, 3 across the slider;
                // the first slide in the backend is the right-most strip, so it gets N
                btn.textContent = HOTSPOT_PREFIX + (N - j);
                btn.setAttribute('aria-label', spot.title || '');

                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    openModal(j, k);
                });

                lock.appendChild(btn);
            });

            layer.appendChild(lock);

            // Caption title, pinned to the right edge of this layer's strip
            if (slide.title) {
                var label = document.createElement('span');
                label.className = 'comparison_label';
                label.textContent = slide.title;
                layer.appendChild(label);
            }

            slider.appendChild(layer);
            slideEls.push(layer);
        });

        // One handle per divider between slides
        for (i = 0; i < N - 1; i++) {
            var handle = document.createElement('div');
            handle.className = 'comparison_handle';
            handle.style.zIndex = DRAG_Z_BASE + i;
            handle.tabIndex = 0;
            handle.setAttribute('role', 'slider');
            handle.setAttribute('aria-valuemin', '0');
            handle.setAttribute('aria-valuemax', '100');

            // The two phases this handle sits between — kept for the
            // accessible label; the grip itself shows drag carets instead.
            var leftPhase = N - i;          // phase revealed to the left
            var rightPhase = N - i - 1;     // phase revealed to the right

            var button = document.createElement('span');
            button.className = 'comparison_handle_button';
            button.innerHTML = HANDLE_ARROWS;
            handle.appendChild(button);

            handle.setAttribute('aria-label', 'Comparison divider ' + leftPhase + '/' + rightPhase);

            setupHandle(handle, i);
            slider.appendChild(handle);
            handleEls.push(handle);
        }

        /* ----------------------------------------------------------
           RESPONSIVE SIZING
           The slider fills its parent's width and its height follows the
           canvas aspect ratio. Each content lock is pinned to the
           slider's current pixel width, so the images and hotspots scale
           together instead of squishing when a clipping window narrows.
        ---------------------------------------------------------- */
        var syncSize = function () {
            var width = slider.clientWidth;

            if (!width) {
                return;
            }

            slideEls.forEach(function (layer) {
                var lock = layer.querySelector('.comparison_lock');

                if (lock) {
                    lock.style.width = width + 'px';
                }
            });

            // Re-measure the labels against the new width
            updateLayers();
        };

        // Observe the slider itself so it refits on ANY size change —
        // parent container resizing, Contao column reflow, etc.
        if (window.ResizeObserver) {
            new window.ResizeObserver(syncSize).observe(slider);
        } else {
            window.addEventListener('resize', syncSize);
        }

        updateLayers();
        syncSize();
    };

    var initAll = function () {
        var galleries = document.querySelectorAll('.comparison_gallery');
        Array.prototype.forEach.call(galleries, initGallery);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
