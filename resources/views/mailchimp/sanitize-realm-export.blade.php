<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noai, noimageai">
  <title>Phone Sanitizer Utility</title>
  <style>
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      max-width: 500px;
      margin: 60px auto;
      padding: 20px;
      background: #f4f6f8;
      color: #333;
    }

    .card {
      background: white;
      padding: 35px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    h2 {
      margin-top: 0;
      color: #111;
    }

    .error-box {
      background: #fef2f2;
      border-left: 4px solid #ef4444;
      color: #991b1b;
      padding: 12px 14px;
      border-radius: 6px;
      font-size: 13px;
      margin-bottom: 16px;
    }

    input[type="file"] {
      margin: 20px 0;
      display: block;
      width: 100%;
      padding: 10px;
      border: 1px dashed #ccc;
      border-radius: 5px;
      background: #fafafa;
      box-sizing: border-box;
    }

    button {
      background: #0070f3;
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 6px;
      cursor: pointer;
      font-size: 16px;
      font-weight: 500;
      width: 100%;
      transition: background 0.2s;
    }

    button:hover {
      background: #0051a8;
    }

    .note {
      font-size: 13px;
      color: #666;
      margin-top: 15px;
      line-height: 1.4;
    }
  </style>
</head>

<body>

  <div class="card">
    <h2>Phone Sanitizer Utility</h2>
    <p>Upload your 4-column CSV file. The script will automatically locate the mobile number column, format it to E.164, and download the cleaned file.</p>

    @if ($errors->any())
      <div class="error-box">
        {{ $errors->first() }}
      </div>
    @endif

    <form action="{{ route('mailchimp.sanitizer.process') }}" method="POST" enctype="multipart/form-data">
      @csrf
      <input type="file" name="realm_csv" id="realm_csv" accept=".csv" required>
      <button type="submit">Sanitize &amp; Download CSV</button>
    </form>

    <div class="note">
      All columns (first name, last name, email) will remain intact. Only the phone digits are modified for compatibility.
    </div>
  </div>

</body>

</html>
