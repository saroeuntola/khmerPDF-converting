<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF to Word Converter</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex items-center justify-center min-h-screen">

    <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-md">
        <h1 class="text-2xl font-bold mb-6 text-center">PDF to Word Converter</h1>

        <form id="pdfForm" action="convert.php" method="post" enctype="multipart/form-data" class="flex flex-col gap-4">
            <input type="file" name="pdf" accept=".pdf" required class="border p-2 rounded">
            <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition">Convert PDF</button>
        </form>

        <div id="loading" class="hidden mt-4 text-center text-gray-600">Processing PDF, please wait...</div>
    </div>

    <script>
        const form = document.getElementById('pdfForm');
        const loading = document.getElementById('loading');

        form.addEventListener('submit', () => {
            loading.classList.remove('hidden');
        });
    </script>

</body>

</html>