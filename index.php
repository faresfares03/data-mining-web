<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة تنقيب البيانات الذكية - Data Mining Sandbox</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sage: {
                            lightest: '#F1F3E0', // الخلفية الأساسية
                            cardBg: '#D2DCB6',   // خلفية البطاقات والنوافذ
                            border: '#A1BC98',   // الحدود والإطارات
                            darkTone: '#778873'  // الأزرار، شريط التنقل والنصوص البارزة
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Cairo', sans-serif; }
    </style>
</head>
<body class="bg-sage-lightest text-sage-darkTone min-h-screen flex flex-col">

    <nav class="bg-sage-darkTone text-sage-lightest shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-2">
                
                <div class="flex items-center flex-shrink-0 bg-sage-border/40 p-2 rounded-lg text-white font-bold text-xs sm:text-sm border border-sage-border/30 font-mono">
                    <span class="sm:inline">📊 DM-Sandbox</span>
                    <span class="inline sm:hidden">📊 DM</span>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-3 flex-nowrap">
                    <button id="nav-dashboard" class="bg-sage-lightest/20 text-white px-2.5 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-sm font-bold transition-colors whitespace-nowrap shadow-sm">
                        لوحة التحكم
                    </button>
                    <button id="nav-docs" class="text-sage-lightest/90 hover:bg-sage-lightest/10 hover:text-white px-2.5 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-sm font-bold transition-colors whitespace-nowrap">
                        الخوارزميات المدعومة
                    </button>
                </div>

            </div>
        </div>
    </nav>

    <main class="flex-grow max-w-7xl w-full mx-auto px-2 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div id="dashboard-zone" class="w-full">
            <?php include 'views/dashboard.php'; ?>
        </div>

        <div id="docs-zone" class="w-full hidden">
            </div>
    </main>

    <footer class="bg-sage-darkTone text-sage-lightest/60 text-center py-4 text-xs sm:text-sm border-t border-sage-border/20 shadow-inner mt-auto">
        منصة تنقيب البيانات - جميع الحقوق محفوظة &copy; 2026
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>