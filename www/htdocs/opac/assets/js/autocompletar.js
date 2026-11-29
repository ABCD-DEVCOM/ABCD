$(function () {
    // PERFORMANCE: only the latest request matters; an older one still running
    // is cancelled, so typing does not pile up requests (4 WXIS calls each).
    var pedidoAutocomplete = null;

    function configurarAutocomplete() {
        var base = $("#base").val(); // It can be empty

        $("#termo-busca").autocomplete({
            source: function (request, response) {
                $("#spinner").show(); // Show the spinner

                // OpacBaseUrl comes from OpacHttp in opac.def (set in head.php), so it also
                // works when the OPAC is the root of the domain. The old guess from the
                // address is kept only as a fallback for pages without OpacBaseUrl.
                var baseUrl = (typeof OpacBaseUrl !== 'undefined' && OpacBaseUrl)
                    ? OpacBaseUrl.replace(/\/+$/, '')
                    : window.location.pathname.split('/opac')[0] + '/opac';

                if (pedidoAutocomplete && pedidoAutocomplete.readyState !== 4) {
                    pedidoAutocomplete.abort();
                }

                pedidoAutocomplete = $.ajax({
                    url: baseUrl + "/json.php",
                    dataType: "json",
                    data: {
                        base: base, // If it's empty, the backend understands!
                        letra: request.term
                    },
                    success: function (data) {
                        $("#spinner").hide();
                        response(data.slice(0, 20)); // Limit 20 suggestions
                    },
                    error: function (xhr, status, error) {
                        if (status === "abort") {
                            response([]); // replaced by a newer request (jQuery UI ignores outdated responses)
                            return;
                        }
                        $("#spinner").hide();
                        console.error("Query error:", error);
                        response([]);
                    }
                });
            },
            minLength: 2,
            // PERFORMANCE: waits for a pause in typing before asking the server (default 300 ms)
            delay: 500,
        });
    }

    configurarAutocomplete(); // First call

    $("#base").on("change", function () {
        $("#termo-busca").val("");
        if ($("#termo-busca").data('ui-autocomplete')) {
            $("#termo-busca").autocomplete("destroy");
        }
        configurarAutocomplete();
    });
});
