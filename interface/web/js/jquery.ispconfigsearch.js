/*
Copyright (c) 2012, ISPConfig UG (haftungsbeschränkt)
All rights reserved.

Redistribution and use in source and binary forms, with or without modification,
are permitted provided that the following conditions are met:

    * Redistributions of source code must retain the above copyright notice,
      this list of conditions and the following disclaimer.
    * Redistributions in binary form must reproduce the above copyright notice,
      this list of conditions and the following disclaimer in the documentation
      and/or other materials provided with the distribution.
    * Neither the name of ISPConfig nor the names of its contributors
      may be used to endorse or promote products derived from this software without
      specific prior written permission.

THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED.
IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT,
INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING,
BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY
OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING
NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE,
EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
*/
(function($) {
	$.fn.ispconfigSearch = function(settings){

		var defaultSettings = {
			dataSrc: '',
			timeout: 500,
			minChars: 2,
			resultBox: '-resultbox',
			resultBoxPosition: 's', // n = north, e = east, s = south, w = west
			cssPrefix: 'gs-',
			fillSearchField: false,
			fillSearchFieldWith: 'title',
			ResultsTextPrefix: '',
			resultsLimit: '$ of % results',
			noResultsText: 'No results.',
			noResultsLimit: '0 results',
			searchFieldWatermark: 'Search',
			displayEmptyCategories: false,
			runJS: true
		};
		
		var previousQ = '';
		var data;
		var settings = $.extend(defaultSettings, settings);
		settings.resultBox = $(this).attr('id')+settings.resultBox;
		
		$(this).attr('autocomplete', 'off');
		if($(this).val() == '') $(this).val(settings.searchFieldWatermark);
		$(this).wrap($('<div/>').addClass(settings.cssPrefix + 'container'));
		var resultBox = $('<ul/>')
			.attr('id', settings.resultBox)
			.addClass(settings.cssPrefix + 'resultbox')
			.hide();
		$(this).after(resultBox);
		var searchField = $(this);

		var timeout = null;
		searchField.keyup(function(event) {
			// 13 = enter, 9 = tab
			if (event.keyCode != 13 && event.keyCode != 9){
				// query value
				var q = searchField.val();
				
				if (settings.minChars > q.length || (q == '' && settings.minChars > 0)){
					resultBox.fadeOut();
					resetTimer(timeout);
				} else {
					if (timeout != null){
						resetTimer(timeout);
					}
					
					timeout = setTimeout(function(){
						searchField.addClass(settings.cssPrefix+'loading');

						// we don't have to perform a new search if the query equals the previous query
						previousQ = q;
						var queryStringCombinator = '?';
						if(settings.dataSrc.indexOf('?') != -1){
							queryStringCombinator = '&';
						}
						$.getJSON(settings.dataSrc+queryStringCombinator+"q="+encodeURIComponent(q), function(data, textStatus){
							if (textStatus == 'success'){
								var $items = $(document.createDocumentFragment());
								var resultsFound = false;

								if($.isEmptyObject(data) === false){
									$.each(data, function(i, category){
										if (category['cdata'].length > 0){
											resultsFound = true;
										}
									});
								}

								if (!resultsFound){
									var $emptyLi = $('<li/>').addClass(settings.cssPrefix + 'cheader');
									$emptyLi.append(
										$('<p/>')
											.addClass(settings.cssPrefix + 'cheader-title')
											.text((settings.ResultsTextPrefix == '' ? '' : settings.ResultsTextPrefix + ': ') + settings.noResultsText)
									);
									$emptyLi.append(
										$('<p/>')
											.addClass(settings.cssPrefix + 'cheader-limit')
											.text(settings.noResultsLimit)
									);
									$items.append($emptyLi);
								} else {
									$.each(data, function(i, category){
										if (settings.displayEmptyCategories || (!settings.displayEmptyCategories && category['cdata'].length != 0)){
											var limit = category['cheader']['limit'];
											var cnt = 0;
											var shownCount = (category['cheader']['limit'] < category['cdata'].length ? category['cheader']['limit'] : category['cdata'].length);
											var limitText = String(settings.resultsLimit)
												.replace(/%/g, String(category['cheader']['total']))
												.replace(/\$/g, String(shownCount));

											var $headerLi = $('<li/>').addClass(settings.cssPrefix + 'cheader');
											$headerLi.append(
												$('<p/>')
													.addClass(settings.cssPrefix + 'cheader-title')
													.text((settings.ResultsTextPrefix == '' ? '' : settings.ResultsTextPrefix + ': ') + category['cheader']['title'])
											);
											$headerLi.append(
												$('<p/>')
													.addClass(settings.cssPrefix + 'cheader-limit')
													.text(limitText)
											);
											$items.append($headerLi);

											$.each(category['cdata'], function (j, item){
												if (cnt < limit){
													var $li = $('<li/>').addClass(settings.cssPrefix + 'cdata');
													var href = (item['url'] != undefined && !/^\s*javascript:/i.test(String(item['url']))) ? String(item['url']) : '#';
													var $link = $('<a/>').attr('href', href);
													if (item['target'] != undefined) {
														$link.attr('target', String(item['target']));
													}
													if (item['onclick'] != undefined || settings.fillSearchField) {
														$link.on('click', function(e) {
															if (href === '#') {
																e.preventDefault();
															}
															if (settings.fillSearchField && item[settings.fillSearchFieldWith] != undefined) {
																searchField.val(String(item[settings.fillSearchFieldWith]));
															}
															if (settings.runJS && typeof item['onclick'] === 'string' && typeof ISPConfig !== 'undefined' && typeof ISPConfig.loadContent === 'function') {
																var m = item['onclick'].match(/ISPConfig\.loadContent\(['"]([^'"]+)['"]\)/);
																if (m) {
																	ISPConfig.loadContent(m[1]);
																}
															}
														});
													}

													var $p = $('<p/>');
													if (item['title'] != undefined) {
														$p.append($('<span/>').addClass(settings.cssPrefix + 'cdata-title').text(String(item['title'])));
													}
													if (item['description'] != undefined) {
														$p.append(document.createTextNode(' ' + String(item['description'])));
													}
													$link.append($p);
													$li.append($link);
													$items.append($li);
												}
												cnt++;
											});
										}
									});
								}

								resultBox.empty().append($items);
								if(settings.resultBoxPosition == 'n'){
									resultBox.css({'position' : 'absolute', 'top' : searchField.position().top-resultBox.outerHeight(), 'left' : searchField.position().left+searchField.outerWidth()-resultBox.outerWidth()}).fadeIn();
								} else if(settings.resultBoxPosition == 'e'){
									resultBox.css({'position' : 'absolute', 'top' : searchField.position().top, 'left' : searchField.position().left+searchField.outerWidth()}).fadeIn();
								} else if(settings.resultBoxPosition == 's'){
									resultBox.css({'position' : 'absolute', 'top' : searchField.position().top+searchField.outerHeight(), 'left' : searchField.position().left+searchField.outerWidth()-resultBox.outerWidth()}).fadeIn();
								} else if(settings.resultBoxPosition == 'w'){
									resultBox.css({'position' : 'absolute', 'top' : searchField.position().top, 'left' : searchField.position().left-resultBox.outerWidth()}).fadeIn();
								} else {
									resultBox.fadeIn();
								}

								searchField.removeClass(settings.cssPrefix+'loading');
							}
						});
					}, settings.timeout);
				}
			}		
		});
		
		searchField.blur(function(){
			resultBox.fadeOut();
			if (searchField.val() == ''){
				searchField.val(settings.searchFieldWatermark);
			}
		});

		searchField.focus(function(){
			if (searchField.val() == previousQ && searchField.val() != ''){
				resultBox.fadeIn();
			} else if(searchField.val() == settings.searchFieldWatermark){
				searchField.val('');
				if(settings.minChars == 0) searchField.trigger('keyup');
			} else if (searchField.val() != ''){
				searchField.trigger('keyup');
			}
		});

	};
	
	function resetTimer(timeout){
		clearTimeout(timeout);
		timeout = null;
	};
})(jQuery);