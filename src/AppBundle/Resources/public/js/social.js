$(document).ready(function() {
    $(".share").socialSharePrivacy({
        language: document.documentElement.lang,
        uri: "https://mediaarea.net",
        services: {
            facebook: {
                action: "recommend",
                font: "verdana"
            },
            twitter: {
                text: "MediaInfo provides easy access to technical and tag information about video and audio files."
            },
            // Google+ is closed and the button of Flattr no longer exists
            gplus: {
                status: false
            },
            flattr: {
                status: false
            }
        }
    });
});
