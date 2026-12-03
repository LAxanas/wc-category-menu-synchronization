(function ($) {
    'use strict';

    function MWCAAccordion($container) {
        this.$container = $container;
        this.config = $container.data('config') || {};
        this.configJson = JSON.stringify(this.config);
        this.limit = parseInt($container.data('limit'), 10) || 20;
        this.offset = parseInt($container.data('offset'), 10) || 0;
        this.loading = false;
        this.searching = false;
        this.originalHtml = '';
        this.searchRequest = null;
        this.searchSequence = 0;
        this.searchOffset = 0;
        this.searchQuery = '';
        this.searchLoadingMore = false;
        this.bindEvents();
    }

    MWCAAccordion.prototype.bindEvents = function () {
        const self = this;
        let searchTimer;

        this.$container.on('click', '.mwca-load-more-btn', function (event) {
            event.preventDefault();
            self.loadMore();
        });

        this.$container.on('click', '.mwca-search-more-btn', function (event) {
            event.preventDefault();
            self.loadMoreSearchResults();
        });

        this.$container.on('click', '.mwca-toggle', function (event) {
            event.preventDefault();
            self.toggleCategory($(this));
        });

        this.$container.on('input', '.mwca-search-input', function () {
            clearTimeout(searchTimer);
            const query = $(this).val().trim();
            searchTimer = setTimeout(function () {
                self.search(query);
            }, 300);
        });
    };

    MWCAAccordion.prototype.loadMore = function () {
        if (this.loading || !this.config.enable_load_more) {
            return;
        }

        this.loading = true;
        const self = this;
        const $button = this.$container.find('.mwca-load-more-btn');
        $button.prop('disabled', true).text(mwcaData.strings.loading);

        $.ajax({
            url: mwcaData.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'mwca_load_more',
                nonce: mwcaData.nonce,
                offset: this.offset,
                limit: this.limit,
                config: this.configJson
            }
        }).done(function (response) {
            if (!response.success) {
                $button.prop('disabled', false).text(mwcaData.strings.retry);
                return;
            }

            self.$container.find('.mwca-category-list').append(response.data.html);
            self.offset = response.data.next_offset;

            if (!response.data.has_more) {
                $button.hide();
            } else {
                $button.prop('disabled', false).text(mwcaData.strings.showMore);
            }
        }).fail(function () {
            $button.prop('disabled', false).text(mwcaData.strings.retry);
        }).always(function () {
            self.loading = false;
        });
    };

    MWCAAccordion.prototype.toggleCategory = function ($button) {
        const $item = $button.closest('.mwca-item');
        const $children = $item.children('.mwca-children');
        const $icon = $button.find('.mwca-icon');
        const termId = $item.data('term-id');

        if ($item.hasClass('mwca-open')) {
            $children.stop(true, true).slideUp(180);
            $item.removeClass('mwca-open');
            $button.attr('aria-expanded', 'false');
            $icon.text('+');
            return;
        }

        if ($children.data('loaded')) {
            $children.stop(true, true).slideDown(180);
            $item.addClass('mwca-open');
            $button.attr('aria-expanded', 'true');
            $icon.text('−');
            return;
        }

        $button.prop('disabled', true);
        $icon.text('…');

        $.ajax({
            url: mwcaData.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'mwca_expand',
                nonce: mwcaData.nonce,
                parent_id: termId,
                config: this.configJson
            }
        }).done(function (response) {
            if (!response.success) {
                $icon.text('!');
                $button.prop('disabled', false);
                return;
            }

            if (response.data.has_children) {
                $children.html(response.data.html).data('loaded', true).slideDown(180);
                $item.addClass('mwca-open');
                $button.attr('aria-expanded', 'true');
                $icon.text('−');
            } else {
                $button.closest('.mwca-item-row').find('.mwca-toggle').replaceWith(
                    $('<span class="mwca-toggle-placeholder" aria-hidden="true"></span>')
                );
            }
        }).fail(function () {
            $icon.text('!');
            $button.prop('disabled', false);
        });
    };

    MWCAAccordion.prototype.search = function (query) {
        if (!this.config.enable_search) {
            return;
        }

        const $list = this.$container.find('.mwca-category-list');
        const $button = this.$container.find('.mwca-load-more-btn');
        const $searchButton = this.$container.find('.mwca-search-more-btn');

        if (this.searchRequest) {
            this.searchRequest.abort();
            this.searchRequest = null;
        }

        this.searchSequence += 1;
        this.searchLoadingMore = false;

        if (query.length < 2) {
            if (this.searching) {
                this.searching = false;
                this.searchQuery = '';
                this.searchOffset = 0;
                $list.empty().append(this.originalHtml);
                $button.show().prop('disabled', false).text(mwcaData.strings.showMore);
            }
            $searchButton.hide().prop('disabled', false).text(mwcaData.strings.showMore);
            return;
        }

        if (!this.searching) {
            this.originalHtml = $list.html();
            this.searching = true;
        }

        if (query !== this.searchQuery) {
            this.searchQuery = query;
            this.searchOffset = 0;
        }

        $button.hide();
        $searchButton.hide().prop('disabled', false).text(mwcaData.strings.showMore);
        this.requestSearchResults(false, this.searchSequence);
    };

    MWCAAccordion.prototype.loadMoreSearchResults = function () {
        if (this.searchLoadingMore || !this.searchQuery) {
            return;
        }

        const append = this.searchOffset > 0;
        this.searchLoadingMore = true;
        this.requestSearchResults(append, this.searchSequence);
    };

    MWCAAccordion.prototype.requestSearchResults = function (append, sequence) {
        const self = this;
        const $list = this.$container.find('.mwca-category-list');
        const $searchButton = this.$container.find('.mwca-search-more-btn');
        const offset = append ? this.searchOffset : 0;

        if (append) {
            $searchButton.prop('disabled', true).text(mwcaData.strings.loading);
        }

        this.searchRequest = $.ajax({
            url: mwcaData.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'mwca_search',
                nonce: mwcaData.nonce,
                search: this.searchQuery,
                offset: offset,
                config: this.configJson
            }
        }).done(function (response) {
            if (sequence !== self.searchSequence) {
                return;
            }

            if (!response.success) {
                $searchButton.show().prop('disabled', false).text(mwcaData.strings.retry);
                return;
            }

            if (response.data.count > 0) {
                if (append) {
                    $list.append(response.data.html);
                } else {
                    $list.html(response.data.html);
                }
            } else {
                if (!append) {
                    $list.empty().append(
                        $('<li class="mwca-no-results"></li>').text(mwcaData.strings.noResults)
                    );
                }
            }
            self.searchOffset = response.data.next_offset;

            if (response.data.has_more) {
                $searchButton.show().prop('disabled', false).text(mwcaData.strings.showMore);
            } else {
                $searchButton.hide();
            }
        }).fail(function () {
            if (sequence === self.searchSequence) {
                $searchButton.show().prop('disabled', false).text(mwcaData.strings.retry);
            }
        }).always(function () {
            if (sequence === self.searchSequence) {
                self.searchRequest = null;
                self.searchLoadingMore = false;
            }
        });
    };

    $(function () {
        $('.mwca-container').each(function () {
            new MWCAAccordion($(this));
        });
    });
})(jQuery);
