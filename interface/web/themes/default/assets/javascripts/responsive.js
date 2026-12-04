ISPConfig.loadPushyMenu = function() {
  // Off-Canvas Menü
  var $mainNavigation = $('#main-navigation');
  var $subNavigation = $('#sidebar');
  var $responsiveNavigation = $('nav.pushy');

  $responsiveNavigation.html('');
  
  // Hauptnavigation
  $('<ul />').appendTo($responsiveNavigation);

  var $addto = false;
  $($mainNavigation).find('a').each(function () {
    var $item = $(this);
    var isactive = $item.hasClass('active');
    var $link = $('<a/>').attr('href', $item.attr('href') || '#');
    if (isactive) {
      $link.addClass('active');
    }

    var capp = $item.attr('data-capp');
    if (capp) {
      $link.attr('data-capp', capp);
    }

    var loadContent = $item.attr('data-load-content');
    if (loadContent) {
      $link.attr('data-load-content', loadContent);
    }

    var iconClass = $item.data('icon-class') || '';
    $link.append($('<i/>').addClass('icon ' + iconClass));
    $link.append(document.createTextNode($item.text()));

    var $newel = $('<li/>').append($link);
    if (isactive) {
      $addto = $newel;
    }
    $responsiveNavigation.find('ul').append($newel);
  });

  // Subnavigation
  if(!$addto) $addto = $responsiveNavigation;
  $('<ul class="subnavi" />').appendTo($addto);

  $($subNavigation).find('a').each(function () {
    var $item = $(this);
    var $link = $('<a/>').attr('href', $item.attr('href') || '#');

    var capp = $item.attr('data-capp');
    if (capp) {
      $link.attr('data-capp', capp);
    }

    var loadContent = $item.attr('data-load-content');
    if (loadContent) {
      $link.attr('data-load-content', loadContent);
    }

    if ($item.hasClass('subnav-header')) {
      $link.addClass('subnav-header');
    }

    $link.text($item.text());
    $responsiveNavigation.find('ul.subnavi').append($('<li/>').append($link));
  });
};
