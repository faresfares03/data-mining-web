<div class="flex flex-col gap-6 sm:gap-8 w-full max-w-4xl mx-auto">
    
    <div class="bg-white p-4 sm:p-6 rounded-2xl border border-sage-border/40 shadow-sm w-full">
        <h2 class="text-lg sm:text-xl font-bold mb-4 sm:mb-6 flex items-center gap-2 text-sage-darkTone">
            <span>📁</span> رفع البيانات والتهيئة
        </h2>
        
        <form id="dataMiningForm" action="upload_handler.php" method="POST" enctype="multipart/form-data" class="space-y-4 sm:space-y-6">
            <div>
                <label class="block text-xs sm:text-sm font-medium text-sage-darkTone/80 mb-2">اختر ملف قاعدة البيانات (CSV, Excel, JSON, XML, TXT):</label>
                <div class="mt-1 flex justify-center px-4 sm:px-6 pt-4 sm:pt-5 pb-5 sm:pb-6 border-2 border-sage-border border-dashed rounded-xl hover:border-sage-darkTone transition-colors bg-sage-lightest/30 cursor-pointer">
                    <div class="space-y-1 text-center">
                        <span class="text-2xl sm:text-3xl text-sage-darkTone/60 block">📤</span>
                        <div class="flex text-xs sm:text-sm text-gray-600 justify-center">
                            <label for="dataset_file" class="relative cursor-pointer bg-transparent rounded-md font-medium text-sage-darkTone hover:text-sage-darkTone/80">
                                <span>اضغط لرفع ملف</span>
                                <input id="dataset_file" name="dataset_file" type="file" accept=".csv, .xlsx, .xls, .json, .xml, .txt" class="sr-only" required>
                            </label>
                        </div>
                        <p class="text-[10px] sm:text-xs text-sage-darkTone/60" id="file_name_placeholder">ولم يتم اختيار ملف بعد</p>
                    </div>
                </div>
            </div>

            <div>
                <label for="algorithm" class="block text-xs sm:text-sm font-medium text-sage-darkTone/80 mb-2">اختر الخوارزمية أو العملية:</label>
                <select id="algorithm" name="algorithm" class="w-full bg-white border border-sage-border rounded-xl px-3 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm text-sage-darkTone focus:outline-none focus:border-sage-darkTone cursor-pointer shadow-sm">
                    <option value="" disabled selected>-- اختر العملية المطلوبة --</option>
                    
                    <optgroup label="1. معالجة وتنظيف البيانات (Pre-processing)" class="text-sage-darkTone font-bold">
                        <option value="cleaning_missing" class="text-gray-700 font-normal">تنظيف البيانات: معالجة القيم المفقودة (NaN)</option>
                        <option value="cleaning_outliers" class="text-gray-700 font-normal">تنظيف البيانات: كشف وحذف القيم الشاذة (Outliers)</option>
                        <option value="norm_range" class="text-gray-700 font-normal">التقييس: تقييس المدى (Range Normalization [0,1])</option>
                        <option value="norm_zscore" class="text-gray-700 font-normal">التقييس: التقييس المعياري (Standard Score / Z-Score)</option>
                    </optgroup>
                    
                    <optgroup label="2. تنقيب الأنماط المتكررة (Frequent Itemsets)" class="text-sage-darkTone font-bold">
                        <option value="apriori" class="text-gray-700 font-normal">خوارزمية Apriori (Level-wise Approach)</option>
                        <option value="eclat" class="text-gray-700 font-normal">خوارزمية Eclat (Tidset Intersection)</option>
                        <option value="fpgrowth" class="text-gray-700 font-normal">خوارزمية FP-Growth (Frequent Pattern Tree)</option>
                    </optgroup>
                    
                    <optgroup label="3. حساب المسافات والمصفوفات (Distances)" class="text-sage-darkTone font-bold">
                        <option value="dist_minkowski" class="text-gray-700 font-normal">مسافة مينكوفسكي (Minkowski Distance)</option>
                        <option value="dist_mahalanobis" class="text-gray-700 font-normal">مسافة ماهالانوبيس (Mahalanobis Distance)</option>
                        <option value="sim_cosine" class="text-gray-700 font-normal">تشابه الجيب (Cosine Similarity)</option>
                    </optgroup>
                </select>
            </div>

            <div id="dynamic_parameters" class="hidden bg-sage-lightest/40 p-3 sm:p-4 rounded-xl border border-sage-border space-y-3 sm:space-y-4">
                <h3 class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-sage-darkTone/80">معاملات الخوارزمية:</h3>
                
                <div id="param_minsup" class="hidden">
                    <label class="block text-[11px] sm:text-xs text-sage-darkTone/80 mb-1">الحد الأدنى للدعم (minsup):</label>
                    <input type="number" name="minsup" min="1" value="3" class="w-full bg-white border border-sage-border rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm text-sage-darkTone shadow-sm focus:outline-none focus:border-sage-darkTone">
                </div>
                <div id="param_minconf" class="hidden">
                    <label class="block text-[11px] sm:text-xs text-sage-darkTone/80 mb-1">الحد الأدنى للموثوقية (minconf):</label>
                    <input type="number" name="minconf" min="0" max="1" step="0.01" value="0.5" class="w-full bg-white border border-sage-border rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm text-sage-darkTone shadow-sm focus:outline-none focus:border-sage-darkTone">
                </div>
                <div id="param_r_value" class="hidden">
                    <label class="block text-[11px] sm:text-xs text-sage-darkTone/80 mb-1">قيمة الأس (r):</label>
                    <input type="number" name="r_exponent" min="1" value="2" class="w-full bg-white border border-sage-border rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm text-sage-darkTone shadow-sm focus:outline-none focus:border-sage-darkTone">
                </div>
            </div>

            <button type="submit" class="w-full bg-sage-darkTone hover:bg-sage-darkTone/90 text-white font-bold py-2.5 sm:py-3 px-4 rounded-xl transition-colors shadow-sm text-xs sm:text-sm">
                 تشغيل وتنقيب البيانات
            </button>
        </form>
    </div>

    <div class="bg-white p-4 sm:p-6 rounded-2xl border border-sage-border/40 shadow-sm min-h-[350px] sm:min-h-[400px] flex flex-col justify-between w-full">
        <h2 class="text-lg sm:text-xl font-bold mb-4 flex items-center gap-2 text-sage-darkTone">
            <span>📈</span> شاشة النتائج والمخرجات المرئية
        </h2>
        
        <div id="output_console" class="flex-grow bg-sage-lightest/20 rounded-xl p-3 sm:p-4 text-xs sm:text-sm text-sage-darkTone border border-sage-border/30 flex items-center justify-center text-center overflow-auto max-w-full">
            <div id="default_message">
                <p class="text-base sm:text-lg text-sage-darkTone/60 mb-2">في انتظار رفع الملف واختيار الخوارزمية...</p>
                <p class="text-[11px] sm:text-xs text-sage-darkTone/40">ستظهر مخرجات الخوارزميات، الجداول، والمخططات البيانية هنا مباشرة.</p>
            </div>
        </div>

        <div id="chart_container" class="hidden bg-sage-lightest/20 rounded-xl p-2 sm:p-4 mt-4 border border-sage-border/30 h-[250px] sm:h-[350px] max-h-[400px] w-full">
            <canvas id="miningChart"></canvas>
        </div>
    </div>
</div>