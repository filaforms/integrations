<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Google Spreadsheet</title>
</head>
<body>
    @if(!$accessToken)
        <script>
            if (window.opener) {
                window.opener.postMessage({ type: 'spreadsheet-error', message: 'Authentication required' }, window.location.origin);
            }
            window.close();
        </script>
    @else
    <script>
        const ACCESS_TOKEN = '{{ $accessToken }}';
        const API_KEY = '{{ $apiKey }}';

        function loadPickerApi() {
            const script = document.createElement('script');
            script.src = 'https://apis.google.com/js/api.js';
            script.onload = () => {
                window.gapi.load('picker', showPicker);
            };
            document.body.appendChild(script);
        }

        function showPicker() {
            const picker = new google.picker.PickerBuilder()
                .addView(google.picker.ViewId.SPREADSHEETS)
                .setOAuthToken(ACCESS_TOKEN)
                .setDeveloperKey(API_KEY)
                .setCallback(pickerCallback)
                .build();

            picker.setVisible(true);
        }

        function pickerCallback(data) {
            if (data[google.picker.Response.ACTION] === google.picker.Action.CANCEL) {
                window.close();
                return;
            }

            if (data[google.picker.Response.ACTION] === google.picker.Action.PICKED) {
                const doc = data[google.picker.Response.DOCUMENTS][0];

                if (window.opener) {
                    window.opener.postMessage({
                        type: 'spreadsheet-selected',
                        spreadsheetId: doc[google.picker.Document.ID],
                        spreadsheetTitle: doc[google.picker.Document.NAME],
                    }, window.location.origin);
                }

                window.close();
            }
        }

        loadPickerApi();
    </script>
    @endif
</body>
</html>
