<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CurrencyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $currencies = Currency::query()->orderBy('is_default', 'desc')
            ->orderBy('is_active', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        return Inertia::render('Admin/Currencies', [
            'currencies' => $currencies->map(fn (Currency $currency) => [
                'id' => $currency->id,
                'name' => $currency->name,
                'code' => $currency->code,
                'symbol_left' => $currency->symbol_left,
                'symbol_right' => $currency->symbol_right,
                'rate_to_vnd' => (float) $currency->rate_to_vnd,
                'decimal_places' => (int) $currency->decimal_places,
                'thousand_separator' => $currency->thousand_separator,
                'is_default' => (bool) $currency->is_default,
                'is_active' => (bool) $currency->is_active,
            ])->values(),
            'currencyCodes' => collect(self::getCurrencyCodes())
                ->map(fn (string $name, string $code) => ['code' => $code, 'name' => $name])
                ->values(),
            'stats' => [
                'total' => $currencies->count(),
                'active' => $currencies->where('is_active', true)->count(),
                'inactive' => $currencies->where('is_active', false)->count(),
                'default' => $currencies->firstWhere('is_default', true)?->code ?? '—',
            ],
            'config' => [
                'storeUrl' => route('admin.currencies.store'),
                'updateUrl' => route('admin.currencies.update', ['currency' => '__ID__']),
                'deleteUrl' => route('admin.currencies.destroy', ['currency' => '__ID__']),
            ],
        ]);
    }

    /**
     * Get list of common currency codes
     */
    public static function getCurrencyCodes()
    {
        return [
            'AED' => 'United Arab Emirates Dirham',
            'AFN' => 'Afghan Afghani',
            'ALL' => 'Albanian Lek',
            'AMD' => 'Armenian Dram',
            'ANG' => 'Netherlands Antillean Guilder',
            'AOA' => 'Angolan Kwanza',
            'ARS' => 'Argentine Peso',
            'AUD' => 'Australian Dollar',
            'AWG' => 'Aruban Florin',
            'AZN' => 'Azerbaijani Manat',
            'BAM' => 'Bosnia-Herzegovina Convertible Mark',
            'BBD' => 'Barbadian Dollar',
            'BDT' => 'Bangladeshi Taka',
            'BGN' => 'Bulgarian Lev',
            'BHD' => 'Bahraini Dinar',
            'BIF' => 'Burundian Franc',
            'BMD' => 'Bermudan Dollar',
            'BND' => 'Brunei Dollar',
            'BOB' => 'Bolivian Boliviano',
            'BRL' => 'Brazilian Real',
            'BSD' => 'Bahamian Dollar',
            'BTN' => 'Bhutanese Ngultrum',
            'BWP' => 'Botswanan Pula',
            'BYN' => 'Belarusian Ruble',
            'BZD' => 'Belize Dollar',
            'CAD' => 'Canadian Dollar',
            'CDF' => 'Congolese Franc',
            'CHF' => 'Swiss Franc',
            'CLP' => 'Chilean Peso',
            'CNY' => 'Chinese Yuan',
            'COP' => 'Colombian Peso',
            'CRC' => 'Costa Rican Colón',
            'CUP' => 'Cuban Peso',
            'CVE' => 'Cape Verdean Escudo',
            'CZK' => 'Czech Koruna',
            'DJF' => 'Djiboutian Franc',
            'DKK' => 'Danish Krone',
            'DOP' => 'Dominican Peso',
            'DZD' => 'Algerian Dinar',
            'EGP' => 'Egyptian Pound',
            'ERN' => 'Eritrean Nakfa',
            'ETB' => 'Ethiopian Birr',
            'EUR' => 'Euro',
            'FJD' => 'Fijian Dollar',
            'FKP' => 'Falkland Islands Pound',
            'GBP' => 'British Pound Sterling',
            'GEL' => 'Georgian Lari',
            'GHS' => 'Ghanaian Cedi',
            'GIP' => 'Gibraltar Pound',
            'GMD' => 'Gambian Dalasi',
            'GNF' => 'Guinean Franc',
            'GTQ' => 'Guatemalan Quetzal',
            'GYD' => 'Guyanaese Dollar',
            'HKD' => 'Hong Kong Dollar',
            'HNL' => 'Honduran Lempira',
            'HRK' => 'Croatian Kuna',
            'HTG' => 'Haitian Gourde',
            'HUF' => 'Hungarian Forint',
            'IDR' => 'Indonesian Rupiah',
            'ILS' => 'Israeli New Sheqel',
            'INR' => 'Indian Rupee',
            'IQD' => 'Iraqi Dinar',
            'IRR' => 'Iranian Rial',
            'ISK' => 'Icelandic Króna',
            'JMD' => 'Jamaican Dollar',
            'JOD' => 'Jordanian Dinar',
            'JPY' => 'Japanese Yen',
            'KES' => 'Kenyan Shilling',
            'KGS' => 'Kyrgystani Som',
            'KHR' => 'Cambodian Riel',
            'KMF' => 'Comorian Franc',
            'KPW' => 'North Korean Won',
            'KRW' => 'South Korean Won',
            'KWD' => 'Kuwaiti Dinar',
            'KYD' => 'Cayman Islands Dollar',
            'KZT' => 'Kazakhstani Tenge',
            'LAK' => 'Laotian Kip',
            'LBP' => 'Lebanese Pound',
            'LKR' => 'Sri Lankan Rupee',
            'LRD' => 'Liberian Dollar',
            'LSL' => 'Lesotho Loti',
            'LYD' => 'Libyan Dinar',
            'MAD' => 'Moroccan Dirham',
            'MDL' => 'Moldovan Leu',
            'MGA' => 'Malagasy Ariary',
            'MKD' => 'Macedonian Denar',
            'MMK' => 'Myanma Kyat',
            'MNT' => 'Mongolian Tugrik',
            'MOP' => 'Macanese Pataca',
            'MRU' => 'Mauritanian Ouguiya',
            'MUR' => 'Mauritian Rupee',
            'MVR' => 'Maldivian Rufiyaa',
            'MWK' => 'Malawian Kwacha',
            'MXN' => 'Mexican Peso',
            'MYR' => 'Malaysian Ringgit',
            'MZN' => 'Mozambican Metical',
            'NAD' => 'Namibian Dollar',
            'NGN' => 'Nigerian Naira',
            'NIO' => 'Nicaraguan Córdoba',
            'NOK' => 'Norwegian Krone',
            'NPR' => 'Nepalese Rupee',
            'NZD' => 'New Zealand Dollar',
            'OMR' => 'Omani Rial',
            'PAB' => 'Panamanian Balboa',
            'PEN' => 'Peruvian Nuevo Sol',
            'PGK' => 'Papua New Guinean Kina',
            'PHP' => 'Philippine Peso',
            'PKR' => 'Pakistani Rupee',
            'PLN' => 'Polish Zloty',
            'PYG' => 'Paraguayan Guarani',
            'QAR' => 'Qatari Rial',
            'RON' => 'Romanian Leu',
            'RSD' => 'Serbian Dinar',
            'RUB' => 'Russian Ruble',
            'RWF' => 'Rwandan Franc',
            'SAR' => 'Saudi Riyal',
            'SBD' => 'Solomon Islands Dollar',
            'SCR' => 'Seychellois Rupee',
            'SDG' => 'Sudanese Pound',
            'SEK' => 'Swedish Krona',
            'SGD' => 'Singapore Dollar',
            'SHP' => 'Saint Helena Pound',
            'SLE' => 'Sierra Leonean Leone',
            'SLL' => 'Sierra Leonean Leone',
            'SOS' => 'Somali Shilling',
            'SRD' => 'Surinamese Dollar',
            'STN' => 'São Tomé and Príncipe Dobra',
            'SYP' => 'Syrian Pound',
            'SZL' => 'Swazi Lilangeni',
            'THB' => 'Thai Baht',
            'TJS' => 'Tajikistani Somoni',
            'TMT' => 'Turkmenistani Manat',
            'TND' => 'Tunisian Dinar',
            'TOP' => 'Tongan Paʻanga',
            'TRY' => 'Turkish Lira',
            'TTD' => 'Trinidad and Tobago Dollar',
            'TVD' => 'Tuvaluan Dollar',
            'TWD' => 'New Taiwan Dollar',
            'TZS' => 'Tanzanian Shilling',
            'UAH' => 'Ukrainian Hryvnia',
            'UGX' => 'Ugandan Shilling',
            'USD' => 'United States Dollar',
            'UYU' => 'Uruguayan Peso',
            'UZS' => 'Uzbekistan Som',
            'VED' => 'Venezuelan Bolívar Soberano',
            'VES' => 'Venezuelan Bolívar',
            'VND' => 'Vietnamese Dong',
            'VUV' => 'Vanuatu Vatu',
            'WST' => 'Samoan Tala',
            'XAF' => 'CFA Franc BEAC',
            'XCD' => 'East Caribbean Dollar',
            'XOF' => 'CFA Franc BCEAO',
            'XPF' => 'CFP Franc',
            'YER' => 'Yemeni Rial',
            'ZAR' => 'South African Rand',
            'ZMW' => 'Zambian Kwacha',
            'ZWL' => 'Zimbabwean Dollar',
        ];
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $currencyCodes = self::getCurrencyCodes();
        $adminPageAssets = ['css' => ['admin-currencies'], 'js' => ['admin-currencies-form']];
        return view('admin.currencies.create', compact('currencyCodes', 'adminPageAssets'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:currencies,code',
            'symbol_left' => 'nullable|string|max:10',
            'symbol_right' => 'nullable|string|max:10',
            'rate_to_vnd' => 'required|numeric|min:0.0001',
            'decimal_places' => 'required|integer|min:0|max:4',
            'thousand_separator' => 'required|in:COMMA,DOT',
            'is_default' => 'nullable|in:0,1,true,false',
            'is_active' => 'nullable|in:0,1,true,false',
        ], [
            'name.required' => 'Vui lòng nhập tên tiền tệ',
            'code.required' => 'Vui lòng chọn mã tiền tệ',
            'code.unique' => 'Mã tiền tệ đã tồn tại',
            'rate_to_vnd.required' => 'Vui lòng nhập tỷ giá so với VND',
            'rate_to_vnd.numeric' => 'Tỷ giá phải là số',
            'rate_to_vnd.min' => 'Tỷ giá phải lớn hơn 0',
            'decimal_places.required' => 'Vui lòng nhập số chữ số thập phân',
            'decimal_places.integer' => 'Số chữ số thập phân phải là số nguyên',
            'decimal_places.min' => 'Số chữ số thập phân phải >= 0',
            'decimal_places.max' => 'Số chữ số thập phân phải <= 4',
            'thousand_separator.required' => 'Vui lòng chọn dấu phân cách',
            'thousand_separator.in' => 'Dấu phân cách không hợp lệ',
        ]);
        
        // Convert COMMA/DOT to actual characters
        if ($validated['thousand_separator'] === 'COMMA') {
            $validated['thousand_separator'] = ',';
        } elseif ($validated['thousand_separator'] === 'DOT') {
            $validated['thousand_separator'] = '.';
        }

        DB::transaction(function() use ($validated, $request) {
            // Handle checkbox values - convert string '1'/'0' to boolean
            $validated['is_default'] = filter_var($request->input('is_default', '0'), FILTER_VALIDATE_BOOLEAN);
            $validated['is_active'] = filter_var($request->input('is_active', '1'), FILTER_VALIDATE_BOOLEAN);
            
            // Nếu đặt làm mặc định, bỏ mặc định của các currency khác
            if ($validated['is_default']) {
                Currency::where('is_default', true)->update(['is_default' => false]);
            }
            
            Currency::create($validated);
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'success', 'message' => 'Thêm tiền tệ thành công!']);
        }

        return redirect()->route('admin.currencies.index')->with('success', 'Thêm tiền tệ thành công!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Currency $currency)
    {
        $currencyCodes = self::getCurrencyCodes();
        $separatorValue = old('thousand_separator')
            ?: ($currency->thousand_separator === ',' ? 'COMMA' : ($currency->thousand_separator === '.' ? 'DOT' : 'COMMA'));
        $adminPageAssets = ['css' => ['admin-currencies'], 'js' => ['admin-currencies-form']];
        return view('admin.currencies.edit', compact('currency', 'currencyCodes', 'separatorValue', 'adminPageAssets'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Currency $currency)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:currencies,code,' . $currency->id,
            'symbol_left' => 'nullable|string|max:10',
            'symbol_right' => 'nullable|string|max:10',
            'rate_to_vnd' => 'required|numeric|min:0.0001',
            'decimal_places' => 'required|integer|min:0|max:4',
            'thousand_separator' => 'required|in:COMMA,DOT',
            'is_default' => 'nullable|in:0,1,true,false',
            'is_active' => 'nullable|in:0,1,true,false',
        ], [
            'name.required' => 'Vui lòng nhập tên tiền tệ',
            'code.required' => 'Vui lòng chọn mã tiền tệ',
            'code.unique' => 'Mã tiền tệ đã tồn tại',
            'rate_to_vnd.required' => 'Vui lòng nhập tỷ giá so với VND',
            'rate_to_vnd.numeric' => 'Tỷ giá phải là số',
            'rate_to_vnd.min' => 'Tỷ giá phải lớn hơn 0',
            'decimal_places.required' => 'Vui lòng nhập số chữ số thập phân',
            'decimal_places.integer' => 'Số chữ số thập phân phải là số nguyên',
            'decimal_places.min' => 'Số chữ số thập phân phải >= 0',
            'decimal_places.max' => 'Số chữ số thập phân phải <= 4',
            'thousand_separator.required' => 'Vui lòng chọn dấu phân cách',
            'thousand_separator.in' => 'Dấu phân cách không hợp lệ',
        ]);
        
        // Convert COMMA/DOT to actual characters
        if ($validated['thousand_separator'] === 'COMMA') {
            $validated['thousand_separator'] = ',';
        } elseif ($validated['thousand_separator'] === 'DOT') {
            $validated['thousand_separator'] = '.';
        }

        DB::transaction(function() use ($validated, $request, $currency) {
            // Handle checkbox values - convert string '1'/'0' to boolean
            $validated['is_default'] = filter_var($request->input('is_default', '0'), FILTER_VALIDATE_BOOLEAN);
            $validated['is_active'] = filter_var($request->input('is_active', '0'), FILTER_VALIDATE_BOOLEAN);
            
            // Nếu đặt làm mặc định, bỏ mặc định của các currency khác
            if ($validated['is_default'] && !$currency->is_default) {
                Currency::where('is_default', true)->where('id', '!=', $currency->id)->update(['is_default' => false]);
            }
            
            $currency->update($validated);
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'success', 'message' => 'Cập nhật tiền tệ thành công!']);
        }

        return redirect()->route('admin.currencies.index')->with('success', 'Cập nhật tiền tệ thành công!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Currency $currency)
    {
        // Không cho xóa nếu là currency mặc định
        if ($currency->is_default) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Không thể xóa tiền tệ mặc định!'], 422);
            }
            return redirect()->route('admin.currencies.index')
                ->with('error', 'Không thể xóa tiền tệ mặc định!');
        }

        // Không cho xóa nếu chỉ còn 1 currency
        if (Currency::count() <= 1) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Phải có ít nhất 1 tiền tệ trong hệ thống.'], 422);
            }
            return redirect()->route('admin.currencies.index')
                ->with('error', 'Không thể xóa! Phải có ít nhất 1 tiền tệ trong hệ thống.');
        }

        $currency->delete();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json(['status' => 'success', 'message' => 'Xóa tiền tệ thành công!']);
        }

        return redirect()->route('admin.currencies.index')->with('success', 'Xóa tiền tệ thành công!');
    }
}
