$(function () {
    // Smoothly reveal the registration card.
    $(".form-card").hide().fadeIn(650);

    $("#supporting_document").on("change", function () {
        const file = this.files[0];
        $("#fileName").text(file ? "Selected: " + file.name : "");
        if (file && file.size > 3 * 1024 * 1024) {
            alert("Please choose a file smaller than 3 MB.");
            this.value = "";
            $("#fileName").text("");
        }
    });

    // Prevent choosing "None of the above" with another medical condition.
    $('input[name="medical_history[]"]').on("change", function () {
        const none = $('input[name="medical_history[]"][value="None of the above"]');
        const others = $('input[name="medical_history[]"]').not(none);
        if ($(this).val() === "None of the above" && $(this).is(":checked")) {
            others.prop("checked", false);
        } else if ($(this).is(":checked")) {
            none.prop("checked", false);
        }
    });

    $("#donorForm").on("submit", function (event) {
        let valid = true;
        const form = this;
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
            valid = false;
        }
        if ($('input[name="organs[]"]:checked').length === 0) {
            event.preventDefault();
            alert("Please select at least one organ or tissue preference.");
            valid = false;
        }
        if (!valid) {
            $(form).addClass("was-validated");
            const firstInvalid = $(form).find(":invalid").first();
            if (firstInvalid.length) $("html, body").animate({scrollTop: firstInvalid.offset().top - 100}, 450);
        } else {
            $(".btn-lifelink[type=submit]").prop("disabled", true).text("Submitting...");
        }
    });

    $(".section-heading").each(function (index) {
        $(this).hide().delay(index * 70).fadeIn(250);
    });
});