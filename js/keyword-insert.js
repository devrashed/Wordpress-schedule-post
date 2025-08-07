
jQuery(document).ready(function ($) {
    $('#generate_button').on('click', function (e) {
        e.preventDefault();
        console.log('Generate button clicked');

        let keywords = $('textarea[name="keywords"]').val();

        $.ajax({
            url: ajax_ob.ajax_url,
            type: 'POST',
            dataType: 'JSON',
            data: {
                action: 'insert_custom_keywords',
                keywords: keywords,
                nonce: ajax_ob.nonce,
            },
            success: function (response) {
                if (response.success) {
                    alert(response.data.message);
                    $('textarea[name="keywords"]').val(''); // Clear
                } else {
                    alert(response.data.message);
                }
            },
            error: function (xhr) {
                alert('An error occurred. Please try again.');
                console.log(xhr.responseText);
            }
        });
    });
});


 /* ===== schedule post ===== */

jQuery(document).ready(function($) {

    let pollingInterval;

    function checkStatus() {
        $.ajax({
            url: ajax_ob.ajax_url,
            method: 'POST',
            data: {
                action: 'check_publish_status',
                nonce: ajax_ob.nonce
            },
            success: function(response) {
                if (response.success && response.data.status === 'completed') {
                    $('#status').text("✅ Schedule completed");
                    clearInterval(pollingInterval);
                } else {
                    $('#status').text("⏳ Schedule is running...");
                }
            },
            error: function() {
                $('#status').text("Error checking status");
            }
        });
    }


    $('#generate_button').on('click', function() {
        const keywords = $('#blog_title').val().trim();
        if (!keywords) {
            alert('Please enter keywords');
            return;
        }

        $.ajax({
            url: ajax_ob.ajax_url,
            method: 'POST',
            data: {
                action: 'insert_custom_keywords',
                nonce: ajax_ob.nonce,
                keywords: keywords
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data.message);
                } else {
                    alert(response.data.message);
                }
            },
            error: function() {
                alert("Failed to insert keywords.");
            }
        });
    });

    $('#start_publish').on('click', function() {
        $('#status').text("⏳ Schedule is running...");

        $.ajax({
            url: ajax_ob.ajax_url,
            method: 'POST',
            data: {
                action: 'keyword_auto_publisher',
                nonce: ajax_ob.nonce
            },
            success: function(response) {
                if (response.success) {
                    pollingInterval = setInterval(checkStatus, 5000); // every 5s
                } else {
                    $('#status').text("Failed to start schedule");
                }
            },
            error: function(xhr) {
                $('#status').text("Error starting schedule. " + xhr.responseText);
            }
        });
    });
});