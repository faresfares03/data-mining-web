document.addEventListener('DOMContentLoaded', function () {
    // جلب عناصر الواجهة الأساسية من الـ DOM
    const fileInput = document.getElementById('dataset_file');
    const filePlaceholder = document.getElementById('file_name_placeholder');
    const algoSelect = document.getElementById('algorithm');
    const dynamicParams = document.getElementById('dynamic_parameters');
    const form = document.getElementById('dataMiningForm');
    const outputConsole = document.getElementById('output_console');
    const chartContainer = document.getElementById('chart_container');
    
    // جلب عناصر التبديل بين الصفحات
    const navDashboard = document.getElementById('nav-dashboard');
    const navDocs = document.getElementById('nav-docs');
    const dashboardZone = document.getElementById('dashboard-zone');
    const docsZone = document.getElementById('docs-zone');

    // جلب حقول المعاملات الديناميكية الخاصة بالخوارزميات
    const paramMinsup = document.getElementById('param_minsup');
    const paramMinconf = document.getElementById('param_minconf');
    const paramRValue = document.getElementById('param_r_value');

    let currentChart = null; // متغير مركزي للاحتفاظ بالرسم الحالي لتحديثه أو تدميره لمنع التداخل

    // قاموس ترجمة أسماء الأعمدة والمصطلحات إلى اللغة العربية
    const translationDictionary = {
        'itemset': 'مجموعة البنود',
        'support': 'الدعم (Support)',
        'confidence': 'الثقة (Confidence)',
        'antecedent': 'المقدمة (Antecedent)',
        'consequent': 'النتيجة (Consequent)',
        'headers': 'الخصائص / الأعمدة',
        'removed_count': 'عدد السجلات المحذوفة',
        'total_transactions': 'إجمالي المعاملات',
        'minsup_threshold': 'حد الدعم الأدنى',
        'minconf_threshold': 'حد الثقة الأدنى',
        'max_level_reached': 'أعلى مستوى تم الوصول إليه'
    };

    function translate(key) {
        return translationDictionary[key.toLowerCase()] || key;
    }

    // ------------------ نظام التبديل الديناميكي بين الصفحات ------------------
    navDashboard.addEventListener('click', function() {
        docsZone.classList.add('hidden');
        dashboardZone.classList.remove('hidden');
        navDocs.className = "text-sage-lightest/80 hover:bg-sage-lightest/10 hover:text-white px-3 py-2 rounded-md text-sm font-medium transition-colors";
        navDashboard.className = "bg-sage-lightest/20 text-white px-3 py-2 rounded-md text-sm font-medium transition-colors";
    });

    navDocs.addEventListener('click', function() {
        dashboardZone.classList.add('hidden');
        docsZone.classList.remove('hidden');
        navDashboard.className = "text-sage-lightest/80 hover:bg-sage-lightest/10 hover:text-white px-3 py-2 rounded-md text-sm font-medium transition-colors";
        navDocs.className = "bg-sage-lightest/20 text-white px-3 py-2 rounded-md text-sm font-medium transition-colors";
        
        // بناء واجهة الخوارزميات المدعومة الفاتحة والمنظمة برميًا بالكامل
        renderDocumentation();
    });

    function renderDocumentation() {
        docsZone.innerHTML = `
            <div class="space-y-8 animate-fadeIn">
                <div class="bg-white p-6 rounded-2xl border border-sage-border/40 shadow-sm">
                    <h2 class="text-2xl font-bold text-sage-darkTone mb-2">📋 دليل الخوارزميات والعمليات المدعومة</h2>
                    <p class="text-sm text-gray-600">توثيق رياضي وبرمجي شامل للمنظومة الذكية المبنية وفقاً للمنهجية الأكاديمية لمساق تنقيب البيانات.</p>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-sage-border/40 shadow-sm space-y-4">
                    <h3 class="text-lg font-bold text-indigo-700 pb-2 border-b border-gray-150">1. تهيئة وتنظيف البيانات (Pre-processing)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 bg-sage-lightest/30 rounded-xl border border-sage-border/30">
                            <h4 class="font-bold text-gray-800 mb-1">تقييس المدى (Range Normalization)</h4>
                            <p class="text-gray-600 mb-2">يقوم بتحجيم وتوحيد نطاق الخصائص الرقمية لتقع بدقة بين [0, 1] لمنع طغيان عمود ذو قيم ضخمة على المقاييس البينية.</p>
                            <code class="block bg-white p-2 rounded border border-sage-border font-mono text-center text-indigo-600 font-bold">x' = (x - min) / (max - min)</code>
                        </div>
                        <div class="p-4 bg-sage-lightest/30 rounded-xl border border-sage-border/30">
                            <h4 class="font-bold text-gray-800 mb-1">التقييس المعياري (Z-Score Normalization)</h4>
                            <p class="text-gray-600 mb-2">يحول قيم العمود ليصبح متوسطها الحسابي صفراً وانحرافها المعياري واحداً، وهو ممتاز للتوزيعات الطبيعية.</p>
                            <code class="block bg-white p-2 rounded border border-sage-border font-mono text-center text-indigo-600 font-bold">x' = (x - μ) / σ</code>
                        </div>
                        <div class="p-4 bg-sage-lightest/30 rounded-xl border border-sage-border/30">
                            <h4 class="font-bold text-gray-800 mb-1">معالجة القيم المفقودة (Missing Values)</h4>
                            <p class="text-gray-600">يرصد الخلايا الفارغة أو الـ NaN، ويعوض النقص بحساب المتوسط الحسابي التراكمي المتاح للعمود (omitnan).</p>
                        </div>
                        <div class="p-4 bg-sage-lightest/30 rounded-xl border border-sage-border/30">
                            <h4 class="font-bold text-gray-800 mb-1">تصفية القيم الشاذة (Outliers Filtering)</h4>
                            <p class="text-gray-600">يفحص السجلات عبر التوزيع المعياري؛ ويستبعد تلقائياً السطر بأكمله إذا اشتمل على قيمة تبعد عن المتوسط بأكثر من 3 درجات معيارية.</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-sage-border/40 shadow-sm space-y-4">
                    <h3 class="text-lg font-bold text-emerald-700 pb-2 border-b border-gray-150">2. تنقيب الأنماط المتكررة (Frequent Itemsets)</h3>
                    <div class="space-y-4 text-xs">
                        <div class="p-4 bg-gray-50 rounded-xl border border-gray-200">
                            <h4 class="font-bold text-gray-800 text-sm mb-1">خوارزمية Apriori</h4>
                            <p class="text-gray-600 mb-2">تعتمد على الاستكشاف المستند إلى المستويات (Level-wise Approach). تستخدم خاصية التقليم (Pruning Property) الشهيرة: إذا كانت مجموعة البنود غير متكررة، فإن جميع مجموعاتها الفائقة مستحيلة التكرار أيضاً.</p>
                            <span class="text-indigo-600 font-bold">المعادلة:</span> <code class="bg-white px-2 py-0.5 rounded border font-mono">Confidence(X ➔ Y) = Support(XY) / Support(X)</code>
                        </div>
                        <div class="p-4 bg-gray-50 rounded-xl border border-gray-200">
                            <h4 class="font-bold text-gray-800 text-sm mb-1">خوارزمية Eclat</h4>
                            <p class="text-gray-600 mb-2">تحدث طفرة في السرعة عبر تحويل قاعدة البيانات إلى الصيغة العمودية (Vertical Format). بدلاً من فحص المعاملات سطراً بسطر، تحتفظ لكل عنصر بقائمة المعاملات التي ظهر فيها (Tidset).</p>
                            <span class="text-indigo-600 font-bold">المعادلة:</span> <code class="bg-white px-2 py-0.5 rounded border font-mono">t(XY) = t(X) ∩ t(Y)</code> يعني حساب الدعم التراكمي يتم عبر تقاطع الـ Tidsets فقط.
                        </div>
                        <div class="p-4 bg-gray-50 rounded-xl border border-gray-200">
                            <h4 class="font-bold text-gray-800 text-sm mb-1">خوارزمية FP-Growth</h4>
                            <p class="text-gray-600">تقوم بضغط السجلات بالكامل في هيكل شجري مضغوط يُدعى FP-Tree، ثم تستخرج البنود مباشرة وعودياً عبر بناء الأشجار والجداول المشروطة بدون تكبد عناء توليد المرشحين (Candidates).</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-sage-border/40 shadow-sm space-y-4">
                    <h3 class="text-lg font-bold text-amber-700 pb-2 border-b border-gray-150">3. مقاييس التباعد والمسافات (Distances & Matrices)</h3>
                    <div class="space-y-4 text-xs">
                        <div class="p-4 bg-sage-lightest/30 rounded-xl border border-sage-border/30">
                            <h4 class="font-bold text-gray-800 text-sm mb-1">مسافة مينكوفسكي (Minkowski Distance)</h4>
                            <p class="text-gray-600 mb-2">هي المعادلة العامة التي يُشتق منها تباعد السجلات الرقمية في الفضاء متعدد الأبعاد بناءً على قيمة الأس r:</p>
                            <ul class="list-disc list-inside space-y-1 text-gray-600 mb-2 mr-2">
                                <li>عندما <span class="font-bold text-gray-800">r = 1</span> تنتج مسافة مانهاتن (Manhattan) مجموع الفروق المطلقة.</li>
                                <li>عندما <span class="font-bold text-gray-800">r = 2</span> تنتج المسافة الإقليدية (Euclidean) الافتراضية للخط المستقيم.</li>
                            </ul>
                        </div>
                        <div class="p-4 bg-sage-lightest/30 rounded-xl border border-sage-border/30">
                            <h4 class="font-bold text-gray-800 text-sm mb-1">تشابه الجيب (Cosine Similarity)</h4>
                            <p class="text-gray-600 mb-1">تقيس زاوية الاتجاه البيني للمتجهات الرقمية بغض النظر عن حجمها المادي، وتتراوح قيمتها من صفر إلى واحد صحيح يدل على التطابق التام.</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // ------------------ التفاعل مع حقل اختيار الملف ------------------
    fileInput.addEventListener('change', function () {
        if (this.files && this.files.length > 0) {
            filePlaceholder.textContent = `📄 الملف المختار: ${this.files[0].name}`;
            filePlaceholder.classList.remove('text-gray-400');
            filePlaceholder.classList.add('text-emerald-600', 'font-semibold');
        }
    });

    // التحكم في المعاملات الديناميكية
    algoSelect.addEventListener('change', function () {
        const value = this.value;
        dynamicParams.classList.add('hidden');
        paramMinsup.classList.add('hidden');
        paramMinconf.classList.add('hidden');
        paramRValue.classList.add('hidden');

        if (['apriori', 'eclat', 'fpgrowth'].includes(value)) {
            dynamicParams.classList.remove('hidden');
            paramMinsup.classList.remove('hidden');
            if (value === 'apriori' || value === 'fpgrowth') {
                paramMinconf.classList.remove('hidden');
            }
        } else if (value === 'dist_minkowski') {
            dynamicParams.classList.remove('hidden');
            paramRValue.classList.remove('hidden');
        }
    });

    // اعتراض حدث إرسال النموذج ومعالجته عبر الـ Fetch AJAX
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        
        chartContainer.classList.add('hidden');
        outputConsole.className = "flex-grow bg-sage-lightest/20 rounded-xl p-4 text-sm border border-sage-border/30 flex items-center justify-center text-center";
        outputConsole.innerHTML = `
            <div class="text-center space-y-3">
                <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-indigo-600 mx-auto"></div>
                <p class="text-indigo-600 font-medium">جاري رفع وتعبئة البيانات وتطبيق الخوارزمية برمجياً...</p>
            </div>
        `;

        const formData = new FormData(form);

        fetch('upload_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(uploadRes => {
            if (uploadRes.status === 'error') {
                throw new Error(uploadRes.message);
            }
            return fetch('process.php', {
                method: 'POST',
                body: formData
            });
        })
        .then(response => response.json())
        .then(processRes => {
            if (processRes.status === 'error') {
                outputConsole.innerHTML = `<p class="text-red-500">❌ خطأ أثناء المعالجة: ${processRes.message}</p>`;
                return;
            }
            renderResults(processRes);
        })
        .catch(error => {
            outputConsole.innerHTML = `
                <div class="text-center p-4">
                    <p class="text-red-500 font-bold mb-2">❌ فشلت العملية</p>
                    <p class="text-xs text-gray-400">${error.message}</p>
                </div>
            `;
        });
    });

    // دالة عرض النتائج المحدثة بالأعمدة المعرّبة بالكامل والنمط الفاتح
    function renderResults(res) {
        outputConsole.className = "flex-grow bg-white rounded-xl p-6 font-sans text-sm overflow-auto text-gray-700 border border-sage-border/40 block text-right shadow-inner";
        
        let htmlOutput = `
            <div class="space-y-6">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 bg-indigo-50 p-4 rounded-xl border border-indigo-100">
                    <div>
                        <h3 class="text-indigo-700 font-bold text-base">🎉 اكتملت عملية تحليل البيانات بنجاح</h3>
                        <p class="text-xs text-gray-500 mt-1">${res.data.meta || 'تمت معالجة مصفوفة المتجهات طبقاً للقوانين الرياضية للمساق.'}</p>
                    </div>
                    <span class="bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs px-3 py-1 rounded-full font-mono font-bold">
                        ${res.type.toUpperCase()}
                    </span>
                </div>
        `;

        if ((res.type === 'normalization' || res.type === 'cleaning') && res.data.headers) {
            const previewData = res.data.normalized_preview || res.data.cleaned_matrix || res.data.cleaned_matrix_preview;
            
            if (res.data.removed_count !== undefined) {
                htmlOutput += `
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-amber-800 flex items-center gap-3">
                        <span class="text-2xl">⚠️</span>
                        <div>
                            <p class="text-xs text-amber-600 font-bold">${translate('removed_count')}</p>
                            <p class="text-sm font-bold">تم رصد واستبعاد <span class="text-lg font-mono font-black text-amber-700">${res.data.removed_count}</span> سجلات شاذة تبعد عن حدود التوزيع المعياري الافتراضي.</p>
                        </div>
                    </div>
                `;
            }

            htmlOutput += `
                <div class="space-y-2">
                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">📋 معاينة مصفوفة البيانات المعالجة (أول 10 سجلات):</h4>
                    <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-sm">
                        <table class="w-full text-right border-collapse bg-white text-xs">
                            <thead>
                                <tr class="bg-gray-100 text-gray-600 border-b border-gray-200">
                                    <th class="p-3 font-semibold text-center w-12">الرقم التسلسلي</th>
                                    ${res.data.headers.map(h => `<th class="p-3 font-semibold text-gray-700">${h}</th>`).join('')}
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                ${previewData.map((row, rIdx) => `
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="p-3 text-center text-gray-400 font-mono">${rIdx + 1}</td>
                                        ${row.map(val => `
                                            <td class="p-3 font-mono ${val === null ? 'text-red-500 font-sans font-bold bg-red-50' : 'text-emerald-700'}">
                                                ${val !== null ? val : 'قيمة مفقودة (NaN)'}
                                            </td>
                                        `).join('')}
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
        }
        else if (res.type === 'frequent_patterns' && res.data.frequent_itemsets) {
            htmlOutput += `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider flex items-center gap-1">
                            <span>🔥</span> مجموعات البنود المتكررة (Frequent Itemsets):
                        </h4>
                        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm max-h-[300px]">
                            <table class="w-full text-right text-xs">
                                <thead class="bg-gray-100 text-gray-600 sticky top-0 border-b border-gray-200">
                                    <tr>
                                        <th class="p-3">${translate('itemset')}</th>
                                        <th class="p-3 text-center w-32">${translate('support')}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    ${res.data.frequent_itemsets.map(p => `
                                        <tr class="hover:bg-gray-50">
                                            <td class="p-3">
                                                <div class="flex flex-wrap gap-1">
                                                    ${p.itemset.map(item => `<span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded border border-gray-200 font-mono text-[11px]">${item}</span>`).join('')}
                                                </div>
                                            </td>
                                            <td class="p-3 text-center font-mono text-indigo-600 font-bold bg-indigo-50/30">${p.support}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider flex items-center gap-1">
                            <span>🧠</span> قواعد الارتباط القوية (Strong Association Rules):
                        </h4>
                        <div class="space-y-2 overflow-y-auto max-h-[300px] pr-1">
                            ${res.data.association_rules && res.data.association_rules.length > 0 ? 
                                res.data.association_rules.map(rule => `
                                    <div class="bg-white p-3 rounded-xl border border-gray-200 hover:shadow-sm transition-all flex flex-col gap-2">
                                        <div class="flex items-center flex-wrap gap-2 text-xs">
                                            <div class="flex flex-col gap-1">
                                                <span class="text-[10px] text-gray-400 font-bold">${translate('antecedent')}:</span>
                                                <div class="flex gap-1">${rule.antecedent.map(a => `<span class="text-emerald-700 font-mono font-bold">${a}</span>`).join(', ')}</div>
                                            </div>
                                            <span class="text-gray-400 font-bold mt-3">⬅️</span>
                                            <div class="flex flex-col gap-1">
                                                <span class="text-[10px] text-gray-400 font-bold">${translate('consequent')}:</span>
                                                <div class="flex gap-1">${rule.consequent.map(c => `<span class="text-indigo-400 font-mono font-bold">${c}</span>`).join(', ')}</div>
                                            </div>
                                        </div>
                                        <div class="flex gap-4 text-[11px] text-gray-400 font-mono pt-1 border-t border-gray-100">
                                            <div>${translate('support')}: <span class="text-gray-700 font-bold">${rule.support}</span></div>
                                            <div>${translate('confidence')}: <span class="text-amber-600 font-bold">${(rule.confidence * 100).toFixed(1)}%</span></div>
                                        </div>
                                    </div>
                                `).join('')
                                : `<p class="text-gray-400 text-xs text-center py-8">لم تتخطى أي قاعدة حد الموثوقية المعين حالياً.</p>`
                            }
                        </div>
                    </div>
                </div>
            `;
        }
        else if (res.type === 'distance_matrix' || res.type === 'similarity_matrix') {
            const matrixData = res.data.distance_matrix || res.data.similarity_matrix;
            const isDistance = res.type === 'distance_matrix';

            htmlOutput += `
                <div class="space-y-2">
                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">
                        📊 مصفوفة العلاقات المتناظرة الإحصائية (أول ${matrixData.length} سجلات رقمية):
                    </h4>
                    <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-sm">
                        <table class="w-full text-center border-collapse bg-white text-xs font-mono">
                            <thead>
                                <tr class="bg-gray-100 text-gray-600 border-b border-gray-200">
                                    <th class="p-3 font-sans font-semibold w-24">رقم السجل</th>
                                    ${matrixData.map((_, idx) => `<th class="p-3 font-semibold text-gray-700">سجل ${idx + 1}</th>`).join('')}
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                ${matrixData.map((row, rIdx) => `
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="p-3 bg-gray-50 text-gray-600 font-sans font-medium border-l border-gray-200">سجل ${rIdx + 1}</td>
                                        ${row.map((val, cIdx) => {
                                            const isDiagonal = rIdx === cIdx;
                                            return `
                                                <td class="p-3 ${isDiagonal ? 'text-gray-400 font-bold bg-gray-50' : (isDistance ? 'text-indigo-600 font-bold' : 'text-amber-600 font-bold')}">
                                                    ${val}
                                                </td>
                                            `;
                                        }).join('')}
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
        }

        htmlOutput += `</div>`;
        outputConsole.innerHTML = htmlOutput;

        // ---------- تشغيل وتوليد الرسم البياني التفاعلي ----------
        chartContainer.classList.remove('hidden');
        if (currentChart) {
            currentChart.destroy();
        }

        const ctx = document.getElementById('miningChart').getContext('2d');
        let chartLabels = [];
        let chartData = [];
        let chartType = 'bar';
        let chartTitle = '';

        if (res.type === 'frequent_patterns' && res.data.frequent_itemsets) {
            chartTitle = 'مستويات الدعم (Support) لأعلى الأنماط المتكررة';
            const topPatterns = res.data.frequent_itemsets.slice(0, 8);
            chartLabels = topPatterns.map(p => p.itemset.join(' + '));
            chartData = topPatterns.map(p => p.support);
        }
        else if ((res.type === 'distance_matrix' || res.type === 'similarity_matrix') && matrixData) {
            const isDistance = res.type === 'distance_matrix';
            chartTitle = isDistance ? 'معدل التباعد التراكمي لكل سجل' : 'معدل التشابه التراكمي لكل سجل';
            chartType = 'line';
            chartLabels = matrixData.map((_, idx) => `السجل ${idx + 1}`);
            chartData = matrixData.map(row => row.reduce((a, b) => a + b, 0) / row.length);
        }
        else if (res.data.removed_count !== undefined) {
            chartTitle = 'نسبة السجلات بعد تصفية القيم الشاذة';
            chartType = 'pie';
            chartLabels = ['سجلات سليمة ومحفوظة', 'قيم شاذة محذوفة'];
            chartData = [res.data.cleaned_matrix_preview.length, res.data.removed_count];
        }

        currentChart = new Chart(ctx, {
            type: chartType,
            data: {
                labels: chartLabels,
                datasets: [{
                    label: chartTitle,
                    data: chartData,
                    backgroundColor: [
                        'rgba(99, 102, 241, 0.6)',
                        'rgba(16, 185, 129, 0.6)',
                        'rgba(245, 158, 11, 0.6)',
                        'rgba(239, 68, 68, 0.6)',
                        'rgba(139, 92, 246, 0.6)'
                    ],
                    borderColor: 'rgba(0, 0, 0, 0.05)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: '#4b5563', font: { family: 'Cairo', size: 11, weight: 'bold' } } }
                },
                scales: chartType !== 'pie' ? {
                    y: { ticks: { color: '#4b5563' }, grid: { color: '#e5e7eb' } },
                    x: { ticks: { color: '#4b5563' }, grid: { color: '#e5e7eb' } }
                } : {}
            }
        });
    }
});