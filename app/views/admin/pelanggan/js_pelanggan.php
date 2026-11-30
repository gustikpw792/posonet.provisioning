<script src="<?= base_url('assets/inspinia271/js/plugins/dataTables/datatables.min.js') ?>"></script>
<script src="<?= base_url('assets/inspinia271/js/plugins/datapicker/bootstrap-datepicker.js') ?>"></script>
<script src="<?= base_url('assets/inspinia271/js/plugins/select2/select2.full.min.js') ?>"></script>
<!-- <script src="</?php //echo base_url('assets/inspinia271/js/plugins/chosen/chosen.jquery.js') ?>"></script> -->

<script>
  var save_method, wilMethod, pdf_data, id_odp, id_odp2;

  $(function() {
    getSelect();
  });

  function getSelect() {
    $('[name="id_wilayah"]').load("<?= site_url('getselect/pilih_mul/wilayah/id_wilayah/wilayah') ?>");
    $('[name="id_paket"]').load("<?= site_url('getselect/pilih_mul_dua/paket/id_paket/tarif/nama_paket') ?>");
    $('[name="status"]').load("<?= site_url('getselect/get_enum_values/pelanggan/status') ?>");
    $('[name="id_karyawan"]').load("<?php echo site_url('getselect/pilih_mul_dua/karyawan/id_karyawan/kode_karyawan/nama_lengkap/') ?>"); // gunakan ini jika id jabatan belum diketahui

  }

  var id_wilayah = $('[name="id_wilayah"]').select2({
    placeholder: "--Wilayah Pelanggan--",
    width: "100%",
  });
  var id_paket = $('[name="id_paket"]').select2({
    placeholder: "--Paket Berlangganan--",
    width: "100%",
  });
  var zstatus = $('[name="status"]').select2({
    placeholder: "Status Berlangganan",
    width: "100%",
  });

  id_odp = $('#id_odp').select2({
    minimumInputLength: 3, // Optional: Minimum characters to type before searching
    ajax: {
      url: '<?= site_url('odp/s2_get_data_for_select2') ?>', // Your CodeIgniter AJAX endpoint
      dataType: 'json',
      delay: 250, // Delay in milliseconds before sending the request
      data: function(params) {
        return {
          search: params.term, // Search term from the user input
          page: params.page // For pagination
        };
      },
      processResults: function(data, params) {
        params.page = params.page || 1;
        return {
          results: data.items, // Array of objects with 'id' and 'text'
          pagination: {
            more: (params.page * 10) < data.total_count // Example for pagination
          }
        };
      },
      cache: true
    },
    placeholder: 'Cari ODP...',
    width: "100%",
    // dropdownParent : $('#myModal')

  });

  $('.table-responsive').on('show.bs.dropdown', function() {
    $('.table-responsive').css("overflow", "inherit");
  });

  $('.table-responsive').on('hide.bs.dropdown', function() {
    $('.table-responsive').css("overflow", "auto");
  })

  var table, logTable;
  $(document).ready(function() {
    $("#formChangeSsid").validate({
      rules: {
        wpa_keyx: {
          required: true,
          minlength: 8
        },
        wpa_keyz: {
          required: true,
          minlength: 8
        },
      }
    });
    // $('.btnFokus').focus(); // fokus ke field ketika tombol tambah di klik
    $('.date').datepicker({
      todayBtn: "linked",
      keyboardNavigation: true,
      forceParse: false,
      calendarWeeks: true,
      autoclose: true,
      format: "yyyy-mm-dd",
      language: 'id'
    });

    $("[name='id_wilayah']").on("change", function() {
      if (save_method == 'add') {
        getCode(id_wilayah.val());
      } else if (save_method == 'update' && wilMethod == 'on') {
        getCode(id_wilayah.val());
      }
    });

    table = $('#table').DataTable({
      processing: true, //Feature control the processing indicator.
      serverSide: true, //Feature control DataTables' server-side processing mode.
      order: [], //Initial no order.
      responsive: true,
      // Load data for the table's content from an Ajax source
      ajax: {
        url: "<?= site_url('pelanggan/ajax_list') ?>",
        type: "POST",
        data: function(d) {
          pdf_data = d;
        }
      },
      info: false,
      // scrollY:        "500px",
      // scrollX:        true,
      // scrollCollapse: true,
      // paging:         false,
      // fixedColumns:   true,
      //Set column definition initialisation properties.
      columnDefs: [{
          visible: false,
          targets: [3], //last column
          // orderable: false, //set not orderable
        },
        {
          targets: [-1], //last column
          orderable: false, //set not orderable
        },
      ],

      // Grouping
      // drawCallback: function(settings) {
      //   var api = this.api();
      //   var rows = api.rows({
      //     page: 'current'
      //   }).nodes();
      //   var last = null;

      //   api.column(3, {
      //     page: 'current'
      //   }).data().each(function(group, i) {
      //     if (last !== group) {
      //       $(rows).eq(i).before(
      //         '<tr class="group bg-default"><td colspan="9" class="font-bold">' + group + '</td></tr>'
      //       );

      //       last = group;
      //     }
      //   });
      // },

      pageLength: 10,
      // responsive: true,
      // dom: '<"html5buttons"B>lTfgitp',
      // buttons: [{
      //     // text: '<span class="text-success" id="step1"><i class="fa fa-plus"></i> Tambah</span>',
      //     // action: function(e, dt, node, config) {
      //     //   adds();
      //     // }
      //     text: 'DyingGasp',
      //     action: function(e, dt, node, config) {
      //       table.search('DyingGasp').draw();
      //     }
      //   },

      //   {
      //     extend: 'print',
      //     exportOptions: {
      //       columns: [1, 2, 3, 4, 5, 6, 7]
      //     },
      //     customize: function(win) {
      //       $(win.document.body).addClass('white-bg');
      //       $(win.document.body).css('font-size', '10px');

      //       $(win.document.body).find('table')
      //         .addClass('compact')
      //         .css('font-size', 'inherit');
      //     }
      //   }
      // ]

    });

    // Matikan pencarian otomatis pada tombol bawaan dan buat kustomisasi
    $('.dataTables_filter input')
      .unbind() // Memutus fungsi bawaan DataTables
      .bind('keyup', function(e) {
        const value = this.value;

        // Bersihkan timeout sebelumnya (fitur delay)
        clearTimeout(window.searchTimeout);

        // Setel delay baru sebelum eksekusi pencarian
        window.searchTimeout = setTimeout(function() {
          // Cek apakah jumlah karakter memenuhi batas minimum ATAU input dikosongkan
          if (value.length >= 3 || value.length === 0) {
            table.search(value).draw();
          }
        }, 200); // Delay 400ms
      });

    /**
     * COBA DATATABLE ROW DETAILS
     */


    /**
     * END 
     */

    <?php
    if (isset($_GET['search'])) {
      echo "table.search('" . html_escape($this->input->get('search')) . "').draw();";
    }
    ?>

    $("input").change(function() {
      $(this).parent().parent().removeClass('has-error');
      $(this).next().empty();
    });
    $("textarea").change(function() {
      $(this).parent().parent().removeClass('has-error');
      $(this).next().empty();
    });
  });
</script>

<script type="text/javascript">
  function tespdf() {
    $.ajax({
      url: "http://localhost/posotv.org/pelanggan/exportpdf",
      type: "POST",
      data: pdf_data,
      dataType: "JSON",
      success: function(data) {
        console.log(data);
      }
    });
  }

  function reload_table() {
    table.ajax.reload(null, false); //reload datatable ajax
  }

  function getCode(wil) {
    $.ajax({
      url: "<?= site_url('pelanggan/aicode/') ?>" + wil,
      type: "GET",
      dataType: "JSON",
      success: function(data) {
        if (data.newCode == '----FULL----') {
          $("#btnSave").text('Slot NoPel FULL');
          $("#btnSave").attr('disabled', true);
        } else {
          $("#btnSave").text('Register ONU');
          $("#btnSave").attr('disabled', false);
        }
        $('[name="no_pelanggan"]').val(data.newCode);
        // $('[name="no_pelanggan"]').val(data.newCode).attr("readonly", "false");
      },
      error: function(jqXHR, textStatus, errorThrown) {
        notif('Gagal mengambil Kode Pelanggan Baru! \n' + errorThrown, 'Error', 'error');
      }
    });
  }

  function adds() {
    $("#btnSave").text('Register ONU');
    $("#btnSave").attr('disabled', false);
    save_method = 'add';
    wilMethod = 'on';
    // $('#form')[0].reset(); // reset form on modals
    $('[name="id_pelanggan"]').val('');
    $('.ketupload').text('Pilih file foto ktp!');
    $('.ktpfilename').val('');
    id_wilayah.val(null);
    id_paket.val(null).trigger('change');
    id_odp.val(null).trigger('change');
    zstatus.val('AKTIF').trigger('change');
    $('.date').val("").datepicker("update");
    // $('#myModal').modal('show'); // show bootstrap modal
    $('#divRegisterForm').toggle('slow'); // show bootstrap modal
    $('.help-block').empty();
    $('.form-group').removeClass('has-error');
    // $('.fokus').focus();
    $('.modal-title').text('Add <?= ucwords(str_replace('_', ' ', $active)); ?>'); // Set Title to Bootstrap modal title
  }

  function save() {
    if ($('#btnSave').text() == 'Register ONU') {
      $('#btnSave').text('Registering ONU'); //change button text
      $('#btnSave').attr('disabled', true); //set button enable
    } else {
      $('#btnSave').text('Updating ONU'); //change button text
      $('#btnSave').attr('disabled', true); //set button enable
    }

    var url;
    if ($('[name="id_paket"]').val() == null || $('[name="status"]').val() == '' || $('[name="vlan_profile"]').val() == '') {
      alert('Isi kolom yang kosong! (select VLAN  or PAKET or STATUS wajib diisi)');
      return;
    } else {

      if (save_method == 'add') {
        url = "<?= site_url('pelanggan/save_pelanggan') ?>";
      } else {
        url = "<?= site_url('pelanggan/update_pelanggan') ?>";
      }
      // validateKtp();
      // ajax adding data to database
      $.ajax({
        url: url,
        type: "POST",
        // processData: false, //gunakan ini utk upload file
        // contentType: false, //gunakan ini utk upload file
        // cache: false, //gunakan ini utk upload file
        // async: false, //gunakan ini utk upload file
        // data: new FormData(document.getElementById("form")), //gunakan ini utk upload file
        data: $('#form').serialize(), // gunakan ini utk kirim data selain upload file
        dataType: "JSON",
        success: function(data, status) {
          if (data.status) //if success close modal and reload ajax table
          {
            showUncfg();

            setTimeout(function() {
              connection_status();
              reload_table();
              l.ladda('stop');
            }, 5000);

            // $('#myModal').modal('hide');
            $('#divRegisterForm').hide('slow');
            notif('Berhasil menambah/edit data!', 'Sukses', 'success');
          } else {
            for (var i = 0; i < data.inputerror.length; i++) {
              $('[name="' + data.inputerror[i] + '"]').parent().parent().addClass('has-error'); //select parent twice to select div form-group class and add has-error class
              $('[name="' + data.inputerror[i] + '"]').next().text(data.error_string[i]); //select span help-block class set text error string
            }
          }

          $('#btnSave').text('Register ONU'); //change button text
          $('#btnSave').attr('disabled', false); //set button enable
        },
        error: function(jqXHR, textStatus, errorThrown) {
          notif('Gagal mengUpdate data! \n' + errorThrown, 'Error', 'error');
          $('#btnSave').text('Register ONU'); //change button text
          $('#btnSave').attr('disabled', false); //set button enable
        }
      });
    } //end else


  }

  function edits(id) {
    $('.ketupload').text('Pilih file jika ingin mengganti foto ktp. Abaikan jika tdk ingin mengubahnya!');
    save_method = 'update';
    $('.form-group').removeClass('has-error');
    $('.help-block').empty();

    $('#btnSave').attr('disabled', false); //set button enable

    wilMethod = 'off';
    $('#form')[0].reset(); // reset form on modals
    $.ajax({
      url: "<?= site_url('pelanggan/get_edit/') ?>" + id,
      type: "GET",
      dataType: "JSON",
      success: function(data) {
        $('[name="id_pelanggan"]').val(data.id_pelanggan);
        $('[name="no_pelanggan"]').val(data.no_pelanggan);
        id_wilayah.val(data.id_wilayah).trigger('change');
        wilMethod = 'on';
        id_paket.val(data.id_paket).trigger('change');
        if (data.id_odp == null) {
          id_odp.val(null).trigger('change');
        } else {
          id_odp.val(data.id_odp).trigger('change');
        }

        zstatus.val(data.status).trigger('change');
        $('[name="nama_pelanggan"]').val(data.nama_pelanggan);
        $('[name="telp"]').val(data.telp);
        $('[name="email"]').val(data.email);
        $('[name="tgl_instalasi"]').val(data.tgl_instalasi);
        $('[name="lokasi_map"]').val(decodeURIComponent(data.lokasi_map));
        $('[name="keterangan"]').val(data.keterangan);
        $('[name="no_ktp"]').val(data.no_ktp);

        //OLT
        if (data.gpon_olt == '') {
          $('[name="interface"]').val(data.gpon_onu.split(':')[0]);
        } else {
          $('[name="interface"]').val(data.gpon_olt);
        }
        $('[name="onutype"]').val(data.onu_type);
        $('[name="service_mode"]').val(data.access_mode);
        $('[name="vlan_profile"]').val(data.vlan_profile);
        $('[name="cvlan"]').val(data.cvlan);
        $('[name="serial_number"]').val(data.serial_number).prop('readonly', true);
        $('[name="expired"]').val(data.expired);
        $('[name="odp_number"]').val(data.odp_number);
        $('[name="stb_username"]').val(data.stb_username);
        $('[name="stb_password"]').val(data.stb_password);

        $('#odpName').html("<a href='https://www.google.com/maps/?q=" + data.latlong + "' class='btn btn-outline btn-sm btn-primary' target='_blank'>" + data.odp_name + "</a>");
        // $('[name="odp_location"]').val(decodeURIComponent(data.odp_location));
        id_odp.val(data.id_odp).trigger('change');
        $('[name="sort"]').val(data.sort);


        $('.ktpfilename').text(data.ktp_filename);
        // $('#myModal').modal('show');
        $('#divRegisterForm').show();
        $('.modal-title').text('Edit <?= ucwords(str_replace('_', ' ', $active)); ?>');
        $('#btnSave').text('Update');
        $('#btnSave').attr('disabled', false); //set button enable

      },
      error: function(jqXHR, textStatus, errorThrown) {
        $('#btnSave').text('Update');
        $('#btnSave').attr('disabled', false); //set button enable
        notif('Gagal mengambil data! \n' + errorThrown, 'Error', 'error');
      }
    });
  }

  function deletes(id) {
    if (confirm('Yakin menghapus pelanggan ini?\nSebaiknya data ini diedit, buat Nama Pelanggan KOSONG & status NONAKTIF! Agar nomor pelanggan ini dapat digunakan kembali.')) {
      $.ajax({
        url: "<?= site_url('pelanggan/delete_pelanggan') ?>/" + id,
        type: "POST",
        dataType: "JSON",
        success: function(data) {
          notif('Berhasil menghapus data!', 'Sukses', 'success');
          reload_table();
          // $('.btnFokus').focus();
        },
        error: function(jqXHR, textStatus, errorThrown) {
          notif('Gagal menghapus data!', 'Error', 'error');
        }
      });

    }
  }

  function views(id) {
    $.ajax({
      url: "<?= site_url('pelanggan/vget_edit/') ?>" + id,
      type: "GET",
      dataType: "JSON",
      success: function(data) {
        $('.v1').text(data.no_pelanggan);
        $('.v2').text(data.nama_pelanggan);
        $('.v3').text(data.wilayah);
        $('.v4').text(data.email);
        $('.v6').html(data.tarif);
        $('.v5').html(data.status);
        $('.v7').text(data.tgl_instalasi);
        $('.v8').text(data.telp);
        $('.v9').html(data.lokasi_map);
        $('.v10').html("<span class='text-danger'>" + data.keterangan + "</span>");
        $('.v11').html("<span class='text-default'>" + data.expired + "</span>");
        $('#DetailModal').modal('show');
        $('.modal-title').text('Detail <?= ucwords(str_replace('_', ' ', $active)); ?>');
      },
      error: function(jqXHR, textStatus, errorThrown) {
        notif('Gagal mengambil data!', 'Error', 'error');
      }
    });
  }

  function get_laporan() {
    kodewil = lapWilayah.val();
    status = '';
    link = "<?= site_url() ?>laporan/pelanggan?wilayah=" + kodewil + "&status=" + status;
    window.open(link, '', 'width=800,height=600');
  }

  function validateKtp() {
    if ($('[name="ubahfoto"]').not(':checked') && $('[name="no_ktp"]').val() == '') {
      alert('No KTP dan File KTP harus diisi!');
      return;
    }
  }

  function ubahFoto() {
    if ($('[name="ubahfoto"]').is(':checked')) {
      $('[name="ubahfoto"]').prop('checked', true);
      $('.ketupload').text('File foto ktp siap diupload!');
    } else if ($('[name="ubahfoto"]').not(':checked')) {
      $('[name="ubahfoto"]').prop('checked', true);
      $('.ketupload').text('File foto ktp siap diupload!');
    } else {
      $('[name="ubahfoto"]').prop('checked', false);
    }
  }
</script>

<script>
  var tbl_unconfig, tbl_unspec;

  function uncfg() {
    tbl_unconfig = $('#tb-unconfig').DataTable({
      ajax: {
        'url': "<?= site_url('api_rest_client/newunconfig') ?>",
        'dataSrc': function(d) {
          if (d.status != '200') {
            $('#unconfig').hide();
          } else {
            notif(d.message, 'Founds', 'success');
            $('.uncfg').text(d.message);
            $('#unconfig').show()
            //setelah data uncfg ditampilkan, kirim perintah utk proses reconfig/pindah port jika ada
            if (d.reconfig > 0 || d.pindah_port > 0) {
              reconfig();
            }
          }
          return d.data
        }
      },
      searching: false,
      paging: false,
      info: false
    });
  }

  function unSpec() {
    tbl_unspec = $('#tb-unspec').DataTable({
      ajax: {
        'url': "<?= site_url('pelanggan/get_unspec') ?>",
        'dataSrc': function(d) {
          return d
        }
      },
      searching: false,
      paging: true,
      info: false
    });
  }

  function reconfig() {
    notif('Memulai Reconfig.. Tunggu beberapa saat...', 'Reconfig', 'info');

    $.ajax({
      url: "<?= site_url('api_rest_client/reconfig') ?>",
      type: "POST",
      dataType: "JSON",
      success: function(data) {
        notif(data.message, 'Reconfig success', 'success');
        reload_table();
        setTimeout(function() {
          // Code to be executed after the delay
          tbl_unconfig.destroy().clear();
          uncfg()
        }, 7000);
      },
      error: function(jqXHR, textStatus, errorThrown) {
        notif('Gagal Reconfig!', 'Error', 'error');
        console.log(textStatus);
      }
    });
  }

  function onutype() {
    $.ajax({
      url: "<?= site_url('api_rest_client/onutype') ?>",
      type: "POST",
      dataType: "JSON",
      success: function(data) {
        $('[name="onutype"]').html(data.data);
        $('[name="rep_onutype"]').html(data.data);
      },
      error: function(jqXHR, textStatus, errorThrown) {
        notif('Gagal mengambil OnuType!', 'Error', 'error');
      }
    });
  }

  function regis(interface, model, sn) {
    console.log(interface + model + sn)
    $('#form')[0].reset(); // reset form on modals
    $('[name="interface"]').val(interface);
    $('[name="serial_number"]').val(sn);
    adds()
  }

  function delonu(gpon_onu, permanent = 'no') {
    if (permanent == 'yes') {
      msg = 'Data pelanggan di Database & OLT akan dihapus secara permanent! Yakin?';
    } else {
      msg = 'Data pelanggan di OLT akan dihapus dan akan dikonfigurasi ulang secara otomatis!';
    }
    // if (confirm('Yakin menghapus pelanggan ini?\nSebaiknya data ini diedit, buat Nama Pelanggan KOSONG & status NONAKTIF! Agar nomor pelanggan ini dapat digunakan kembali.')) {
    if (confirm('Perhatian! ' + msg)) {
      $.post("<?= site_url('api_rest_client/no_onu') ?>", {
          gpon_onu: gpon_onu,
          permanent: permanent,
        },
        function(data, status) {
          if (status) notif(data.message, 'Sukses', 'success');
          reload_table();
          setTimeout(function() {
            // Code to be executed after the delay
            tbl_unconfig.destroy().clear();
            uncfg()
          }, 7000);
        },
        'json'
      );
    }
  }

  function show_raw_content(mode, data) {
    if (mode == 'attenuation') {
      url = "<?= site_url('api_rest_client/raw_attenuation') ?>";
    }
    if (mode == 'iphost') {
      url = "<?= site_url('api_rest_client/raw_iphost') ?>";
    }
    if (mode == 'wanip') {
      url = "<?= site_url('api_rest_client/raw_wanip') ?>";
    }
    if (mode == 'detail-info') {
      url = "<?= site_url('api_rest_client/raw_detailinfo') ?>";
    }
    if (mode == 'onu-run') {
      url = "<?= site_url('api_rest_client/raw_onu_runcfg') ?>";
    }
    if (mode == 'card') {
      url = "<?= site_url('api_rest_client/raw_card') ?>";
    }
    if (mode == 'vlan-summary') {
      url = "<?= site_url('api_rest_client/raw_vlan_summary') ?>";
    }
    if (mode == 'gpon-profile-vlan') {
      url = "<?= site_url('api_rest_client/raw_gpon_onu_profile_vlan') ?>";
    }
    if (mode == 'gpon-profile-tcont') {
      url = "<?= site_url('api_rest_client/raw_gpon_profile_tcont') ?>";
    }
    if (mode == 'gpon-profile-traffic') {
      url = "<?= site_url('api_rest_client/raw_gpon_profile_traffic') ?>";
    }
    if (mode == 'onu-type') {
      url = "<?= site_url('api_rest_client/raw_onu_type') ?>";
    }
    if (mode == 'ip-route') {
      url = "<?= site_url('api_rest_client/raw_ip_route') ?>";
    }
    if (mode == 'interfaces') {
      url = "<?= site_url('api_rest_client/showInterfaces') ?>";
    }
    if (mode == 'log') {
      url = "<?= site_url('api_rest_client/showLogEvent') ?>";
    }
    if (mode == 'no-internet') {
      url = "<?= site_url('api_rest_client/noInternet') ?>";
    }

    $.post(url, {
        data: data,
      },
      function(data, status) {
        if (mode == 'log') {
          logTable = $('#log-table').DataTable({
            paging: true,
            pageLength: 25,
            scrollY: 400,
            search: true
          });
        }

        $('#rawdata').html(data.data);
        $('#exampleModalLabel').html(data.header);
        $('#exampleModal').modal('show');
      },
      'json'
    );
  }

  function show_on_map(nopel) {
    // Isi source iframe dan tampilkan modal dengan efek transisi halus
    let targetUrl = '<?= site_url('map_cluster/fetchCluster') ?>/?cari=' + nopel
    // let targetUrl = 'http://localhost/odp-marker/?cari=' + nopel
    $('#iframeOnMap').attr('src', decodeURIComponent(targetUrl));
    $('#mapModal').modal('show');
    $('#mapModalLabel').html('Finding ' + nopel + ' on map');


  }

  function reboot(gpon_onu) {
    if (confirm('Yakin ingin reboot ont?')) {
      $.post(
        "<?= site_url('api_rest_client/reboot') ?>", {
          gpon_onu: gpon_onu
        },
        function(data, status) {
          if (status) notif(data.message, 'Sukses', 'success');
        })
    }
  }

  function restore_factory(gpon_onu) {
    if (confirm('Data SSID akan hilang\nSebaiknya dicatat data SSID pada pelanggan sebelum mereset ONU!')) {
      $.post(
        "<?= site_url('api_rest_client/restore_factory') ?>", {
          gpon_onu: gpon_onu
        },
        function(data, status) {
          if (status) notif(data.message, 'Sukses', 'success');
        })
    }
  }

  function remote(gpon_onu, remote_state) {
    $.post(
      "<?= site_url('api_rest_client/open_remote_onu') ?>", {
        gpon_onu: gpon_onu,
        remote_state: remote_state,
        host_id: '1',
      },
      function(data, status) {
        if (status) {
          notif(data.message, 'Remote Web', 'success');
          if (remote_state == 'enable') window.open(data.link, '_blank');
          // if (remote_state == 'enable') {
          //   $('#remoteOnuModal').modal('show');
          //   $('#frmx').attr('src', data.link);
          //   $('#closeRemote').attr('onclick', "remote('" + gpon_onu + "','disable')");
          // } else {
          //   $('#remoteOnuModal').modal('hide');
          // }
          reload_table();
        } else notif('Error preparing remote web', 'Remote Web', 'error');
      },
      'json')
  }

  function onustate(mode = '') {
    var btn = $('#btn-force-onustate');
    var icon = btn.find('i');

    if (mode == 'force') {
      notif('Silahkan tunggu beberapa saat!', 'Force ONUSTATE', 'warning');
      // 1. Mulai animasi berputar & nonaktifkan tombol
      icon.addClass('fa-spin');
      btn.prop('disabled', true);
    }

    const payload = mode ? {
      mode: mode
    } : {};

    $.post(
        "<?= site_url('api_rest_client/onustate') ?>",
        payload,
        function(data, status) {
          if (status) {
            // $('.v_online').html(data.online);
            // $('.v_offline').html(data.offline);
            $('.v_ont').html(data.total);

            if (data.total_los > 0) {
              $('.v_los').html(data.los);
              $('#btnLos').show();
            }
            if (data.total_no_internet > 0) {
              $('#btnNoInet').show();
              $('.v_no_internet').html('NO-INET ' + data.total_no_internet);
            }

            reload_table();
          } else {
            notif('Error getting ontphase', 'Status ONT', 'error');
            $('#iboxToggle .collapse-link').click();
          }
        },
        'json')
      .fail(function() {
        // Menangani jika terjadi error HTTP (500, 404, timeout, dll)
        notif('Gagal terhubung ke server', 'Status ONT', 'error');
      })
      .always(function() {
        // 3. Hentikan animasi & aktifkan tombol kembali SETELAH $.post selesai
        icon.removeClass('fa-spin');
        btn.prop('disabled', false);
      });
  }

  var tbl_offline;

  function offline() {
    tbl_offline = $('#tb-offline').DataTable({
      ajax: {
        'url': "<?= site_url('api_rest_client/offline') ?>",
        'dataSrc': function(d) {
          if (d.status != '200') {
            $('#offline').hide();
          } else {
            $('.v_offline').html('Offline ' + d.total);
            $('#offline').show();
            return d.data
          }
        }
      },
      searching: false,
      paging: true,
      info: true
    });
  }

  function expired() {
    // tbl_expired.destroy().clear();

    tbl_expired = $('#tb-expired').DataTable({
      ajax: {
        'url': "<?= site_url('api_rest_client/expired') ?>",
        'dataSrc': function(d) {
          if (d.status != '200') {
            $('#expired').hide();
            return d.data
          } else {
            // $('#expired').show()
            return d.data
          }
        }
      },
      searching: false,
      paging: false,
      info: false
    });
  }

  function toggleExpired() {
    $('#expired').toggle();
  }

  function setExpired() {
    $.get("<?= site_url('api_rest_client/setToExpire') ?>", function(data, status) {
      if (status) console.log('Merubah paket profile di router');
    });

  }

  function los() {
    tbl_los = $('#tb-los').DataTable({
      ajax: {
        'url': "<?= site_url('api_rest_client/los') ?>",
        'dataSrc': function(d) {
          if (d.status == '200') {
            $('#los').hide();
            if (d.interface_los.status) {
              // $('#btnLos').hide();
              $('.iface-los').html(d.interface_los.data);
              $('#los').show()
            }
          } else {
            $('#btnLos').hide();
            $('#los').hide();
          }
          return d.data
        }
      },
      searching: false,
      paging: false,
      info: false
    });
  }

  function connection_status() {
    $.get("<?= site_url('api_mikrotik/all_ppp_active') ?>",
      function(data, status) {
        console.log("Message: " + data.message + "\nStatus: " + status);
      }, 'json');
  }

  var id_karyawan = $('[name="id_karyawan"]').select2({
    placeholder: "Pilih Nama Penerima",
    width: "100%",
    // dropdownParent : $('#myModal')
  });

  function item(params = 'hide') {
    if (params == 'hide') {
      $('.hidemode').hide('slow');
    } else {
      $('.hidemode').show('slow');
    }
  }

  function extendPaket(gpon_onu) {
    $("#btnSaveExtendPaket").text('Perpanjang');
    $('#btnSaveExtendPaket').attr('disabled', false);

    $.post(
      "<?= site_url('api_rest_client/getExtendPaket') ?>", {
        gpon_onu: gpon_onu
      },
      function(data, status) {
        $('#extendPaketLabel').html('Perpanjang Paket ' + data.name + ' | ' + data.gpon_onu);
        $('#md_no_pelanggan').text(data.name);
        $('[name="md_nama_paket"]').val(data.nama_paket);
        $('[name="md_gpon_onu"]').val(data.gpon_onu);
        $('[name="md_tgl_expired"]').val(data.expired);

        $('#' + data.metode_pembayaran).prop('checked', true);
        if (data.metode_pembayaran == 'antar') {
          item('show');
        } else {
          item('hide');
          id_karyawan.val(null).trigger('change');
        }

        id_karyawan.val(data.penerima).trigger('change');

        $('#extendPaket').modal('show');

      }, 'json')
  }

  function setTgl(param) {
    $("[name='md_tgl_expired']").val(param);
  }

  function setExtendPaket() {
    $("#btnSaveExtendPaket").text('Processing...');
    // $('#btnSaveExtendPaket').attr('disabled', true);
    $.post(
      "<?= site_url('api_rest_client/setExtendPaket') ?>", {
        gpon_onu: $('[name="md_gpon_onu"]').val(),
        expired: $('[name="md_tgl_expired"]').val(),
      },
      function(data, status) {
        if (status) {
          $('#extendPaket').modal('hide');
          notif(data.message, 'Perpanjang Paket', 'success');
          reload_table();
          setTimeout(function() {
            l.ladda('stop');
          }, 2000);
          $("#btnSaveExtendPaket").text('Perpanjang');
          $('#btnSaveExtendPaket').attr('disabled', false);
        }
      },
      'json')
  }

  function update_onurx() {
    notif('Please wait a few seconds...', 'Updating on progress', 'success');
    $.get("<?= site_url('api_rest_client/pon_power_onurx') ?>",
      function(data, status) {
        notif(data.message, 'Updating power ONU Rx', 'success');
        console.log("Message: " + data.message + "\nStatus: " + status);
        reload_table();
      }, 'json');
  }

  function close_all_remote_web() {
    notif('Please wait a few seconds...', 'Close all remote web on progress', 'success');
    $.get("<?= site_url('api_rest_client/closeAllRemoteWeb') ?>",
      function(data, status) {
        notif(data.message, 'REMOTE WEB MANAGEMENT', 'success');
        console.log("Message: " + data.message + "\nStatus: " + status);
        reload_table();
      }, 'json');
  }

  function unsaved_onu() {
    if (confirm('ONU di OLT yg tidak terdaftar di aplikasi akan ditampilkan!')) {
      notif('Detect unsaved onu', 'Checking on progress', 'warning');
      $.get("<?= site_url('api_rest_client/getUnsyncOnu') ?>",
        function(data, status) {
          notif(data.message, 'Detect UNSYNC ONU success', 'success');
          console.log("Message: " + data.founds + "\nStatus: " + status);
          reload_table();
        }, 'json');
    }
  }

  function getReplaceOnt(gpon_onu) {
    $.post(
      "<?= site_url('api_rest_client/getReplaceOnt') ?>", {
        gpon_onu: gpon_onu
      },
      function(data, status) {
        $('[name="rep_gpon_onu"]').val(data.gpon_onu);
        $('[name="rep_onutype"]').val(data.onu_type);
        $('[name="rep_name"]').val(data.name);
        $('[name="rep_old_sn"]').val(data.serial_number);
        $('#replaceOntModal').modal('show');
      }, 'json')
  }

  function setReplaceOnt() {
    $("#btnSaveReplaceOnt").text('Processing...');
    $('#btnSaveReplaceOnt').attr('disabled', true);
    $.post(
      "<?= site_url('api_rest_client/replaceOnt') ?>", {
        gpon_onu: $('[name="rep_gpon_onu"]').val(),
        rep_onutype: $('[name="rep_onutype"]').val(),
        rep_old_sn: $('[name="rep_old_sn"]').val(),
        rep_new_sn: $('[name="rep_new_sn"]').val(),
      },
      function(data, status) {
        if (status) {
          $('#replaceOntModal').modal('hide');
          notif(data.message, 'Replace ONT successfull', 'success');
          reload_table();
          $("#btnSaveReplaceOnt").text('Replace ONT');
          $('#btnSaveReplaceOnt').attr('disabled', false);
        }
      },
      'json')
  }

  function makeTickets(gpon_onu) {
    $.post(
      "<?= site_url('api_rest_client/getTicketsD') ?>", {
        gpon_onu: gpon_onu
      },
      function(data, status) {
        if (status) {
          $('[name="tic_gpon_onu"]').val(gpon_onu);
          $('[name="tic_scripts"]').val(data.teks);
          // navigator.clipboard.writeText(data.teks);
          $('#ticketsModal').modal('show');
          // $('#ticketsModal').modal('hide');
          // notif(data.message, 'Tickets successfull', 'success');
          // $("#btnSaveTickets").text('Make Ticket');
          // $('#btnSaveTickets').attr('disabled', false);
        }
      },
      'json')
  }

  function show_detail(gpon_onu) {
    $.get("<?= site_url('pelanggan/view_by_id') ?>", {
        gpon_onu: gpon_onu
      },
      function(d, status) { // Callback function saat sukses
        console.log(status);
        if (!d.status) {
          return;
        }
        // Update data ke elemen HTML
        $('#val-nama-header, #val-id-nama').html(d.client.name);
        $('#val-ont-phase').html(d.ont.phase);
        $('#val-tgl-instalasi').html('<i class="fa fa-calendar-check-o text-success"></i> ' + d.client.installation_date);
        $('#val-vendor-header, #val-vendor-table').html(d.ont.vendor);
        $('#val-interface, #val-interface-card').text(d.ont.gpon_onu);
        $('#val-paket').text(d.client.paket);
        $('#val-tarif').text(d.client.tarif);
        $('#val-dbm').html(d.ont.attenuation);
        $('#val-signal-status').html(d.ont.signal_status);
        $('#val-expire').html(d.client.expired);
        $('#val-wilayah').text(d.client.wilayah);
        $('#val-status-langganan').html(d.client.status);
        $('#val-status-odp').html(d.tools.odp);

        // // Update atribut tombol & link
        $('#link-maps').html(d.tools.location);
        $('#btn-show-map').html(d.tools.view_on_map);

        // Update fungsi tombol kontrol
        $('#more_action').html(d.tools.more_action);
        $('#btn-reboot').attr('onclick', "reboot('" + d.ont.gpon_onu + "')");
        $('#btn-remote').attr('onclick', "remote('" + d.ont.gpon_onu + "','enable')");
        // $('#btn-extend').attr('onclick', "extendPaket('" + data.interface + "')");

        // 4. Update Event Diagnostic Buttons
        $('.btn-diag').off('click').on('click', function() {
          var type = $(this).data('type');
          show_raw_content(type, d.ont.gpon_onu);
        });

        $('#info-detail').slideDown(300);
      },
      "json" // Memastikan respon di-parse sebagai JSON
    );

  }

  $(document.body).on('click', '.btn-close-panel', function() {
    // Menyembunyikan panel detail dengan efek slideUp
    $('#info-detail').slideUp(300);
  });

  // Jika ingin menampilkan kembali saat tombol "Detail" diklik dari tabel pelanggan:
  function showDetailPanel() {
    $('#info-detail').slideDown(300);
  }

  function getTickets() {
    $("#btnSaveTickets").text('Processing...');
    $('#btnSaveTickets').attr('disabled', true);
    $.post(
      "<?= site_url('api_rest_client/getTickets') ?>", {
        gpon_onu: $('[name="tic_gpon_onu"]').val(),
        tic_keluhan: $('[name="tic_keluhan"]').val(),
      },
      function(data, status) {
        if (status) {
          $('[name="tic_scripts"]').text(data.teks);
          // navigator.clipboard.writeText(data.teks);
          // $('#ticketsModal').modal('hide');
          // notif(data.message, 'Tickets successfull', 'success');
          $("#btnSaveTickets").text('Make Ticket');
          $('#btnSaveTickets').attr('disabled', false);
        }
      },
      'json')
  }


  function sendTicket(to) {
    $.post(
      "<?= site_url('api_rest_client/sendTicket') ?>", {
        gpon_onu: $('[name="tic_gpon_onu"]').val(),
        tic_scripts: $('[name="tic_scripts"]').val(),
        app: to,
      },
      function(data, status) {
        console.log(data.data.chat.title);
        if (status) {
          notif(data.data.chat.title + 'Telegram', 'Tickets successfull', 'success');
          // $("#btnSaveTickets").text('Make Ticket');
          // $('#btnSaveTickets').attr('disabled', false);
        }
      },
      'json')
  }

  function updateCoordinate() {
    $.post(
      "<?= site_url('Map_cluster/update_all_coordinate') ?>",
      function(data, status) {
        console.log(data);
        if (status) {
          notif('Coodinate', data + 'data Update successfull', 'success');
          // $("#btnSaveTickets").text('Make Ticket');
          // $('#btnSaveTickets').attr('disabled', false);
        }
      },
      'json')
  }

  function copyText() {
    // Get the text field
    var copyText = document.getElementById("skrip");

    // Select the text field
    copyText.select();
    copyText.setSelectionRange(0, 99999); // For mobile devices

    // Copy the text inside the text field
    navigator.clipboard.writeText(copyText.value);
  }

  function setVlanProfile() {
    vlanp = $('#cvlan option:selected').text();
    $('#vlan_profile').val(vlanp);
    // $('[name="keterangan"]').val(vlanp);
  }

  function getVlanProfile() {
    $.get("<?= site_url('api_rest_client/get_profile_vlan') ?>",
      function(data, status) {
        $("#cvlan").html(data.select_option);
      }, 'json');
  }

  function changeSsid(gpon_onu) {
    $('#changessidModal').modal('show');
    $('[name="cs_gpon_onu"]').val(gpon_onu);
  }

  function setSsid(mode) {
    var dataSsid = $('#formChangeSsid').serialize();
    // return;
    $.post(
      "<?= site_url('api_rest_client/changeSsid/') ?>" + mode, dataSsid,
      function(d, status) {
        // console.log(d);
        if (status) {
          notif(d.message, 'Change SSID', 'success');
          $('#formChangeSsid')[0].reset();
          $('#changessidModal').modal('hide');
          setTimeout(function() {
            l.ladda('stop');
          }, 2000)
        }
      },
      'json')
  }

  function hideRegisForm() {
    $("#divRegisterForm").hide();
  }

  function showUncfg() {
    tbl_unconfig.destroy().clear();
    uncfg();
  }

  function gotoSearch(gpon_onu) {
    table.search(gpon_onu).draw();
    $('#exampleModal').modal('hide');
  }



  let wamode = false;

  function modewa(x) {
    wamode = !wamode;
    console.log(wamode);
  }

  $(document).ready(function() {
    getVlanProfile();
    connection_status();
    setExpired();
    onustate();
    uncfg();
    onutype();
    expired();
    offline();
    los();
    unSpec();
  });

  // setInterval(function() {
  //   connection_status();
  //   tbl_offline.destroy().clear();
  //   tbl_expired.destroy().clear();
  //   tbl_unconfig.destroy().clear();
  //   tbl_los.destroy().clear();
  //   onustate();
  //   offline();
  //   expired();
  //   uncfg();
  //   los();
  // }, 300000); //ms

  // document.addEventListener('DOMContentLoaded', function() {
  //   const toggleBtn = document.getElementById('toggleIntervalBtn');
  //   let intervalID;
  //   let isIntervalOn = true;
  //   console.log('Auto-refreshing data is ON.');

  //   toggleBtn.addEventListener('click', function() {
  //       isIntervalOn = !isIntervalOn;
  //       if (!isIntervalOn) {
  //           toggleBtn.textContent = 'Auto Interval: ON';
  //           toggleBtn.classList.remove('btn-default');
  //           toggleBtn.classList.add('btn-success');
  //           // Start the interval
  //           intervalID = setInterval(function() {
  //               // Add your auto-refresh logic here
  //               console.log('Auto-refreshing data...');
  //               // For example, you could call a function that reloads table data
  //               // table.ajax.reload(); 
  //               connection_status();
  //               tbl_offline.destroy().clear();
  //               tbl_expired.destroy().clear();
  //               tbl_unconfig.destroy().clear();
  //               tbl_los.destroy().clear();
  //               onustate();
  //               offline();
  //               expired();
  //               uncfg();
  //               los();
  //           }, 900000); // 15 minutes interval
  //       } else {
  //           toggleBtn.textContent = 'Auto Interval: OFF';
  //           toggleBtn.classList.remove('btn-success');
  //           toggleBtn.classList.add('btn-default');
  //           // Stop the interval
  //           clearInterval(intervalID);
  //           console.log('Auto-refresh stopped.');
  //       }
  //   });
  // });

  document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('toggleIntervalBtn');
    let intervalID;
    let isIntervalOn = false;

    toggleBtn.addEventListener('click', function() {
      isIntervalOn = !isIntervalOn;
      if (isIntervalOn) {
        toggleBtn.textContent = 'Auto Interval: ON';
        toggleBtn.classList.remove('btn-default');
        toggleBtn.classList.add('btn-success');
        // Start the interval
        intervalID = setInterval(function() {
          // Add your auto-refresh logic here
          console.log('Auto-refreshing data...');
          // For example, you could call a function that reloads table data
          // table.ajax.reload(); 
          connection_status();
          tbl_offline.destroy().clear();
          tbl_expired.destroy().clear();
          tbl_unconfig.destroy().clear();
          tbl_los.destroy().clear();
          onustate();
          offline();
          expired();
          uncfg();
          los();
        }, 900000); // 15 minutes interval
      } else {
        toggleBtn.textContent = 'Auto Interval: OFF';
        toggleBtn.classList.remove('btn-success');
        toggleBtn.classList.add('btn-default');
        // Stop the interval
        clearInterval(intervalID);
        console.log('Auto-refresh stopped.');
      }
    });
  });
</script>

<script type="text/javascript">
  var l = $('.ladda-button-demo').ladda();

  l.click(function() {
    // Start loading
    l.ladda('start');

    // Timeout example
    // Do something in backend and then stop ladda
    // setTimeout(function(){
    //     l.ladda('stop');
    // },2000)


  });
</script>
</body>

</html>