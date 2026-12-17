(function () {
  var activePhoneBook;
  var T = function (key) { return (window.PB_TEXT && window.PB_TEXT[key]) || key; };
  var csrf = function () { return $('meta[name="csrf-token"]').attr('content'); };
  var spinner = '<div class="d-flex justify-content-center align-items-center p-5 w-100"><div class="spinner-border spinner-border-sm text-primary"></div></div>';

  function setLoading(target) { $(target).html(spinner); }

  function requirePhonebook() {
    if (activePhoneBook === undefined) {
      notyf.error(T('Please select phonebook'));
      return false;
    }
    return true;
  }

  window.getPhoneBook = function (page, search) {
    page = page || 1;
    search = search || '';
    if (page > 1) $('.load-more').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>' + T('Loading...'));
    $.ajax({
      url: '/get-phonebook?page=' + page + '&search=' + encodeURIComponent(search),
      method: 'GET',
      dataType: 'json',
      success: function (data) {
        if (page === 1) $('.phone-book-list').empty();
        $('.phone-book-list').append(data.html);
        $('.load-phonebook').remove();
        if (page === 1 && $('.phone-book-list .single-phonebook').length === 0) {
          $('.phone-book-list').html('<div class="mpwa-empty py-4"><i class="ti tabler-notebook d-block mb-2 fs-2"></i><span class="small">' + ($('.phone-book-list').data('empty') || 'No phonebook found') + '</span></div>');
        }
        $('.load-more').prop('disabled', false).html('<i class="ti tabler-refresh me-1"></i>' + T('Load More'));
        if (data.current_page >= data.last_page) {
          $('.load-more').hide();
        } else {
          $('.load-more').attr('data-page', data.current_page + 1).show();
        }
        if (activePhoneBook !== undefined) $('.single-phonebook[data-phonebook-id="' + activePhoneBook + '"]').addClass('active');
      }
    });
  };

  window.getContact = function (id, page, search) {
    page = page || 1;
    search = search || '';
    $.ajax({
      url: '/get-contact/' + id + '?page=' + page + '&search=' + encodeURIComponent(search),
      dataType: 'json',
      method: 'GET',
      success: function (data) {
        if (page === 1) {
          $('.contacts-list').html(data.html);
        } else {
          $('.contacts-list .load-more-contact').closest('.text-center').remove();
          $('.contacts-list').append(data.html);
        }
        $('.process-get-contact').remove();
        activePhoneBook = id;
        $('#contactTotal').text(data.total).removeClass('d-none');
        $('.contact-actions .btn').prop('disabled', false);
        if (data.start_page < data.last_page) {
          $('.contacts-list').append('<div class="text-center py-3"><button class="btn btn-label-secondary btn-sm load-more-contact" data-page="' + (data.start_page + 1) + '" data-phonebook-id="' + id + '"><i class="ti tabler-refresh me-1"></i>' + T('Load More') + '</button></div>');
        }
      }
    });
  };

  window.clickPhoneBook = function (id, element) {
    setLoading('.contacts-list');
    $('.single-phonebook').removeClass('active');
    $(element).closest('.single-phonebook').addClass('active');
    $('#activePhonebookName').text($(element).closest('.single-phonebook').data('name'));
    $('.search-contact').val('');
    getContact(id);
  };

  window.clearPhonebook = function () {
    if (!confirm(T('Are you sure?'))) return;
    $.ajax({
      url: '/clear-phonebook',
      headers: { 'X-CSRF-TOKEN': csrf() },
      method: 'DELETE',
      dataType: 'json',
      success: function (data) {
        if (data.error) return notyf.error(data.msg);
        notyf.success(data.msg);
        activePhoneBook = undefined;
        location.reload();
      }
    });
  };

  window.addContact = function () {
    if (requirePhonebook()) bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('addContact')).show();
  };

  window.importContact = function () {
    if (requirePhonebook()) bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('importContacts')).show();
  };

  window.exportContact = function () {
    if (requirePhonebook()) window.location.href = '/contact/export/' + activePhoneBook;
  };

  window.deleteContact = function (id) {
    $.ajax({
      url: '/contact/delete/' + id,
      headers: { 'X-CSRF-TOKEN': csrf() },
      method: 'DELETE',
      dataType: 'json',
      success: function (data) {
        if (data.error) return notyf.error(data.msg);
        notyf.success(data.msg);
        $('#contact-' + id).remove();
        var total = parseInt($('#contactTotal').text(), 10);
        if (!isNaN(total)) $('#contactTotal').text(Math.max(total - 1, 0));
      }
    });
  };

  window.deleteAllContact = function () {
    if (!requirePhonebook()) return;
    if (!confirm(T('Are you sure you want to delete all contacts?'))) return;
    $.ajax({
      url: '/contact/delete-all/' + activePhoneBook,
      headers: { 'X-CSRF-TOKEN': csrf() },
      method: 'DELETE',
      dataType: 'json',
      success: function (data) {
        if (data.error) return notyf.error(data.msg);
        notyf.success(data.msg);
        setLoading('.contacts-list');
        getContact(activePhoneBook);
        getPhoneBook();
      }
    });
  };

  function debounce(element, callback) {
    clearTimeout($.data(element, 'timer'));
    $.data(element, 'timer', setTimeout(callback, 400));
  }

  window.addEventListener("load", function () {
    getPhoneBook();

    $(document).on('click', '.js-copy-name', function () {
      navigator.clipboard.writeText($(this).data('name')).then(function () { notyf.success(T('Copied!')); });
    });

    $('.load-more').on('click', function () {
      getPhoneBook($(this).attr('data-page'), $('.search-phonebook').val());
    });

    $(document).on('click', '.load-more-contact', function () {
      var button = $(this);
      button.html('<span class="spinner-border spinner-border-sm me-2"></span>' + T('Loading...'));
      getContact(button.data('phonebook-id'), button.data('page'), $('.search-contact').val());
    });

    $('.search-contact').on('input', function () {
      if (activePhoneBook === undefined) return;
      var value = $(this).val();
      debounce(this, function () {
        setLoading('.contacts-list');
        getContact(activePhoneBook, 1, value);
      });
    });

    $('.search-phonebook').on('input', function () {
      var value = $(this).val();
      debounce(this, function () { getPhoneBook(1, value); });
    });

    $('.add-contact-form').on('submit', function (event) {
      event.preventDefault();
      $('.input_phonebookid').val(activePhoneBook);
      $.ajax({
        url: '/contact/store',
        method: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function (data) {
          if (data.error) return notyf.error(data.msg);
          notyf.success(data.msg);
          bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('addContact')).hide();
          $('.add-contact-form')[0].reset();
          setLoading('.contacts-list');
          getContact(activePhoneBook);
          getPhoneBook();
        }
      });
    });

    $('#import-contact-form').on('submit', function (event) {
      event.preventDefault();
      var data = new FormData(this);
      data.append('phonebook_id', activePhoneBook);
      data.append('_token', csrf());
      data.append('file', $('#fileContacts')[0].files[0]);
      $.ajax({
        url: '/contact/import',
        method: 'POST',
        data: data,
        dataType: 'json',
        contentType: false,
        processData: false,
        success: function (response) {
          if (response.error) return notyf.error(response.msg);
          notyf.success(response.msg);
          bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('importContacts')).hide();
          $('#import-contact-form')[0].reset();
          setLoading('.contacts-list');
          getContact(activePhoneBook);
          getPhoneBook();
        }
      });
    });
  });
})();
