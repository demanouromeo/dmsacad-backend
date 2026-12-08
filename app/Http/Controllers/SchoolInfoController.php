<?php

namespace App\Http\Controllers;

use App\Models\BasicSchoolConfig;
use App\Models\SchoolYear;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolInfoController extends Controller
{

    public function allSchools()
    {   //echo "Helo";
        $schools = array(
            //"CES_DE_DABAYE", 
            //"CES_DE_KILWO",
            "CES_DE_GUIRVIZA",
            "CES_DE_LDIRI",
            "CES_DE_MOUROUM",
            "CES_DE_SEDEK",
            "CES_DE_YOLDEO",
            "CES_DE_ZIMADO",
            "CETIC_DE_BOGO",
            "CETIC_DE_DARGALA",
            "CETIC_DE_DOUBANE",
            "CETIC_DE_GADOUA",
            //"CETIC_DE_GODOLA",
            "CETIC_DE_MAKARY",
            "COLLEGE_DE_LA_FRATERNITE",
            "COLBIPPOLFOSH",
            "ENIEG_DE_GUIDER",
            "ENIEG_BILINGUE_DE_MAROUA",
            "GBHS_MINAWAO",
            "GBTHS_MEWOULOU",
            "LB_BOGO",
            //"LB_GUISSA",
            //"LB_KARTOUA",
            "LB_KOZA",
            "LB_MAKALINGAI",
            "LB_ZAMAI",
            //"LT_BIDZAR",
            "LT_DOUALARE",
            "LT_GAZAWA",
            "LT_KOZA",
            "LT_LOGONE_BIRNI",
            "LT_MERI",
            "LT_MINDIF",
            "LT_MORA",
            "LYCEE_DE_BALAZA_ALCALI",
            "LYCEE_CLASSIQUE_DE_MAROUA",
            //"LYCEE_DE_BIDZAR",
            "LYCEE_DE_DOGBA",
            "LYCEE_DE_DOMO",
            "LYCEE_DE_DOUALARE",
            "LYCEE_DE_GABOUA",
            "LYCEE_DE_GODOLA",
            "LYCEE_DE_GOUZDA",
            "LYCEE_DE_GUIDER",
            "LYCEE_DE_HARDE_MAROUA",
            "LYCEE_DE_HOULA",
            "LYCEE_DE_KAHEO",
            "LYCEE_DE_KALLIAO",
            "LYCEE_DE_KOTRABA",
            "LYCEE_DE_LOGONE_BIRNI",
            "LYCEE_DE_MAKABAYE",
            "LYCEE_DE_MAROUA_SALAK",
            "LYCEE_DE_MASSAKAL",
            "LYCEE_DE_MOGOM",
            //"LYCEE_DE_MEME",
            "LYCEE_DE_MERI",
            //"LYCEE_DE_MESKINE",
            "LYCEE_DE_MOKIO",
            "LYCEE_DE_PITOA",
            "LYCEE_DE_WAZA",
            "TEST",
            "TEST_PLAY"
        );

        //echo "<br/>".count($schools )."<br/>";
        //response()->json($schools, 200);
        return response()->json($schools, 200);
    }

    public function getSchoolYears(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        $connection = $request->input('connection');
        config(["database.default" => $connection]);
        $schoolYears = DB::select("SELECT sy_id, year, is_current FROM school_year ORDER BY year DESC");
        return response()->json($schoolYears, 200);
    }

    // ADMIN-only (see the role:ADMIN route group) - appends a new row to this connection's own
    // school_year table. `year` has a UNIQUE index (sy_yearUnique) - relied on here the same way
    // FiliereController::saveFiliere relies on nom_filiere's own unique index, rather than a
    // separate SELECT-then-insert existence check. New years are never inserted as is_current=1
    // (see the column's own DB comment: "Only one school year should be current") - nothing in this
    // app currently flips is_current, so a freshly added year stays non-current like every other
    // manually-inserted row (see TestController's own one-off INSERT precedent).
    public function addSchoolYear(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
                'year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        $connection = $request->input('connection');
        $year = $request->input('year');
        config(["database.default" => $connection]);

        try {
            $schoolYear = new SchoolYear();
            $schoolYear->year = $year;
            $schoolYear->description = '';
            $schoolYear->is_current = 0;
            $schoolYear->save();
            return response()->json([
                'status' => true,
                'message' => 'School year added successfully',
                'sy_id' => $schoolYear->sy_id,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Operation failed: A school year with the same name [' . $year . '] already exists.',
            ], 409); //409 = Conflict
        }
    }

    public function getClassificationParam(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        //first and second sequence of the term
        $connection = $request->input("connection");
        $year = $request->input("year");
        config(["database.default" => $connection]);
        //echo "Connection: $connection -- Year: $year -- Section: $sectionParam \n";
        try {
            $sy_id = MyHelper::getSchoolYearID($year);

            $params = DB::select("SELECT `nb_matieres_rate`, `total_coef_rate`,`classified`, 
                `class_specific`, `term_specific` FROM `classifiedparam` WHERE $sy_id");
            return response()->json($params, 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve classification parameters: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function allSchoolConfig(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        $connection = $request->input("connection");
        $year = $request->input("year"); //Will be used to find sy_id         
        config(["database.default" => $connection]);
        //echo "Connection: $connection -- Year: $year\n";
        try {
            //$config = BasicSchoolConfig::where('sy_id', '=', $sy_id)->get();
            $config = BasicSchoolConfig::all();
            //$config = BasicSchoolConfig::where('sy_id', '=', $sy_id)->first();
            return response()->json($config, 200);
        } catch (\Throwable $e) {
            return response()->json([], 500); //ERROR OCCURS; 500 = Internal Server Error
        }
    }

    public function allSchoolConfigOfYear(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
                'year' => 'required|string',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        $connection = $request->input("connection");
        $year = $request->input("year"); //Will be used to find sy_id
        config(["database.default" => $connection]);
        $sy_id = MyHelper::getSchoolYearID($year);

        try {
            $config = DB::select("SELECT `id`, `number_of_sequences`, `classe_max_size`, `name_fr`, `name_en`,
             `del_regionale_fr`, `del_regionale_en`,`del_dept_fr`, `del_dept_en`, `phone1`, 
             `email`, `pobox`, `logo_path`, `type`, `date_signature`, `lieu_signature`, 
             `school_matricule`, `school_matricule`, `str1` as ref_transfert, 
             `str2` as ref_document FROM `basic_school_config` 
             WHERE sy_id = $sy_id");
            return response()->json($config, 200);
        } catch (\Throwable $e) {
            return response()->json([], 500); //ERROR OCCURS; 500 = Internal Server Error
        }
    }

    // Streams the school logo file through the API rather than the client hitting the static
    // public/images/{connection}/logo/logo.* path directly. The static path works fine for plain
    // <img> display, but embedding the logo into an exported PDF requires reading it back out of a
    // <canvas>, which the browser blocks (tainted canvas) unless the response carries
    // Access-Control-Allow-Origin - the remote host's static-file CDN doesn't send that header and
    // it isn't something this app can configure from here. Routes under /api/* already get it from
    // Laravel's own CORS middleware (confirmed working remotely for every other endpoint), so
    // serving the same file through here sidesteps the gap without needing any server config change.
    public function schoolLogo(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        $connection = $request->input('connection');
        $dir = public_path("images/{$connection}/logo");
        foreach (['png', 'jpg', 'jpeg'] as $ext) {
            $path = "{$dir}/logo.{$ext}";
            if (file_exists($path)) {
                return response()->file($path);
            }
        }
        return response()->json(['status' => false, 'message' => 'Logo not found'], 404);
    }

    public function getSchoolYearID(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
                'year' => 'required|string',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        $year = $request->input('year');
        $connection = $request->input('connection');
        config(["database.default" => $connection]);
        return MyHelper::getSchoolYearID($year);
    }

    public function saveSchoolInfo(Request $request)
    {
        try {
            $request->validate([
                'year' => 'required|string',
                'connection' => 'required|string',
                'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
                'schoolName' => 'required|string|min:2|max:50', //schoolName FR
                'schoolNameEN' => 'required|string|min:2|max:50',
                'delRegionFR' => 'nullable|string|min:2|max:50',
                'delRegionEN' => 'nullable|string|min:2|max:50',
                'delDeptFR' => 'nullable|string|min:2|max:50',
                'delDeptEN' => 'nullable|string|min:2|max:50',
                'phone' => 'required|string|min:5|max:10',
                'email' => 'nullable|email',
                'pobox' => 'nullable|string|min:2|max:20',
                'type' => 'required|string|min:2|max:50',
                'signDate' => 'required|string|date_format:Y-m-d',
                'signPlace' => 'required|string|min:2|max:30',
                'immt' => 'nullable|string|min:2|max:50',
                'str1' => 'nullable|string|min:2|max:50',
                'str2' => 'nullable|string|min:2|max:50',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }


        $year = $request->input('year');
        $connection = $request->input('connection');
        config(["database.default" => $connection]);
        $sy_id = MyHelper::getSchoolYearID($year);

        $schoolConfigRef = BasicSchoolConfig::where('sy_id', '=', $sy_id)->first();

        // The logo is optional on every save (matches the 'nullable' validation rule above) -
        // only move/replace the file on disk and update logo_path when the client actually sent
        // one. Without this check, resaving the form without re-picking a logo would either crash
        // (no file to move) or blow away a perfectly good existing logo.
        $logoPath = $schoolConfigRef->logo_path ?? null;
        if ($request->hasFile('logo')) {
            $imageName = 'logo.' . $request->logo->extension();
            try {
                $request->logo->move(public_path("images/$connection/logo"), $imageName);
            } catch (\Throwable $th) {
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to upload logo: ' . $th->getMessage(),
                ], 500);
            }
            //echo "Logo uploaded successfully to '$logoPath'";
            $logoPath = "images/$connection/logo/" . $imageName;
        }

        $schoolConfig = new BasicSchoolConfig();
        $schoolConfig->sy_id = $sy_id;
        $schoolConfig->name_fr = $request->schoolName;
        $schoolConfig->name_en = $request->schoolNameEN;
        $schoolConfig->del_regionale_fr = $request->delRegionFR;
        $schoolConfig->del_regionale_en = $request->delRegionEN;
        $schoolConfig->del_dept_fr = $request->delDeptFR;
        $schoolConfig->del_dept_en = $request->delDeptEN;
        $schoolConfig->phone1 = $request->phone;
        $schoolConfig->email = $request->email;
        $schoolConfig->pobox = $request->pobox;
        $schoolConfig->type = $request->type;
        $schoolConfig->date_signature = $request->signDate;
        $schoolConfig->lieu_signature = $request->signPlace;
        $schoolConfig->school_matricule = $request->immt;
        $schoolConfig->str1 = $request->str1;
        $schoolConfig->str2 = $request->str2;
        $schoolConfig->logo_path = $logoPath;

        if (is_null($schoolConfigRef)) {
            try {
                $schoolConfig->save();
            } catch (\Throwable $th) {
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to save School configuration for year: ' . $year . ' Error: ' . $th->getMessage(),
                ], 500);
            }
        } else {

            try {
                // $schoolConfig is a fresh, never-persisted instance (`exists` is false), so
                // calling ->update() on it is a no-op (Eloquent short-circuits to `return
                // false` without running any SQL). The record to update is $schoolConfigRef,
                // fetched above - apply the newly-set attributes to that instead.
                $query = $schoolConfigRef->update($schoolConfig->getAttributes());
                if ($query) {
                    return response()->json([
                        'status' => true,
                        'message' => 'School configuration successfully saved',
                    ], 200);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Operation Failed. A configuration for year: ' . $year . ' exists already. So we tried to update the config but this did not work. No Exception thrown, but update returned false.',
                    ], 500); // 409 Conflict. Maybe the record already exists or some other conflict occurred.
                }
            } catch (\Throwable $th) {
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to save config: ' . $th->getMessage(),
                ], 500);
            }
        }
    }

    public function updateSchoolInfo(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
                'year' => 'required|string',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        $connection = $request->input('connection');
        config(["database.default" => $connection]);
        $schoolConfig = new BasicSchoolConfig();
        $year = $request->input('year');
        $sy_id = MyHelper::getSchoolYearID($year);
        $name_fr = $request->schoolName;
        $name_en = $request->schoolNameEN;
        $del_regionale_fr = $request->delRegionFR;
        $del_regionale_en = $request->delRegionEN;
        $del_dept_fr = $request->delDeptFR;
        $del_dept_en = $request->delDeptEN;
        $phone1 = $request->phone;
        $email = $request->email;
        $pobox = $request->pobox;
        $type = $request->type;
        $date_signature = $request->signDate;
        $lieu_signature = $request->signPlace;
        $school_matricule = $request->immt;
        //$img64 = $request->image;


        $schoolConfig->sy_id = $sy_id;
        $schoolConfig->name_fr = $name_fr;
        $schoolConfig->name_en = $name_en;
        $schoolConfig->del_regionale_fr = $del_regionale_fr;
        $schoolConfig->del_regionale_en = $del_regionale_en;
        $schoolConfig->del_dept_fr = $del_dept_fr;
        $schoolConfig->del_dept_en = $del_dept_en;
        $schoolConfig->phone1 = $phone1;
        $schoolConfig->email = $email;
        $schoolConfig->pobox = $pobox;
        $schoolConfig->type = $type;
        $schoolConfig->date_signature = $date_signature;
        $schoolConfig->lieu_signature = $lieu_signature;
        $schoolConfig->school_matricule = $school_matricule;
        $schoolConfig->str1 = $request->str1;
        $schoolConfig->str2 = $request->str2;

        $query = 1;
        try {
            $query = $schoolConfig->save();
        } catch (\Throwable $e) {
            //echo '<br/>ERROR: ' . $e->getMessage() . "<br/> we shall try to update instead<br/>";
            //Exists already let's try update
            //echo "lets try to update<br/>";
            $conf = BasicSchoolConfig::where('sy_id', "=", "$sy_id")->first();
            if (!is_null($conf)) {
                //echo "\$conf is not null<br/>";
                $conf->sy_id = $sy_id;
                $conf->name_fr = $name_fr;
                $conf->name_en = $name_en;
                $conf->del_regionale_fr = $del_regionale_fr;
                $conf->del_regionale_en = $del_regionale_en;
                $conf->del_dept_fr = $del_dept_fr;
                $conf->del_dept_en = $del_dept_en;
                //echo "[$phone1]<br/>";
                if (empty($phone1) || $phone1 == "null") {
                    $conf->phone1 = 0;
                } else {
                    $conf->phone1 = $phone1;
                }
                $conf->email = $email;
                $conf->pobox = $pobox;
                $conf->type = $type;
                $conf->date_signature = $date_signature;
                $conf->lieu_signature = $lieu_signature;
                $conf->school_matricule = $school_matricule;
                $conf->update();
            } else {
                $query = -2; //Operation failed
                //echo '<br/>ERROR: ' . $e->getMessage(); 
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to update config: ' . $e->getMessage(),
                ], 500);
            }
        } //End try-catch

        //echo "$query";
        return response()->json([
            'status' => true,
            'message' => 'School configuration successfully updated',
        ], 200);
    }

    // val1 = annual report card average computation method (1 = Calcul simple, 0 = Calcul
    // complexe), val2 = affichagePromotion (1 = show the student's next-year classe when promoted,
    // 0 = leave it blank for manual fill-in). Both are whole-school settings - one row per school
    // year on the same basic_school_config table School basic info already writes to - not
    // per-user, so they don't belong in the frontend's localStorage. Purely additive to this
    // controller: doesn't touch any existing method/route/column above.
    public function getAnnualReportCardParams(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
                'year' => 'required|string',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        $connection = $request->input('connection');
        $year = $request->input('year');
        config(["database.default" => $connection]);
        $sy_id = MyHelper::getSchoolYearID($year);

        try {
            $config = BasicSchoolConfig::where('sy_id', '=', $sy_id)->first();
            if (is_null($config)) {
                return response()->json([
                    'status' => false,
                    'message' => 'No school configuration found for year: ' . $year,
                ], 404);
            }
            return response()->json([
                'status' => true,
                'computationMethod' => $config->val1,
                'affichagePromotion' => $config->val2,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve annual report card parameters: ' . $e->getMessage(),
            ], 500);
        }
    }

    // Update-only: val1/val2 live on the same row School basic info creates, and that row requires
    // several NOT NULL columns (name_fr, name_en, phone1) this endpoint has no value for - so unlike
    // ClassifiedparamController's find-or-create pattern, a missing row here is a 404 asking the
    // admin to fill in the school's basic information first, rather than inserting an incomplete row.
    public function saveAnnualReportCardParams(Request $request)
    {
        try {
            $request->validate([
                'connection' => 'required|string',
                'year' => 'required|string',
                'computationMethod' => 'required|integer|min:0|max:1',
                'affichagePromotion' => 'required|integer|min:0|max:1',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed: ' . $th->getMessage(),
            ], 422);
        }
        $connection = $request->input('connection');
        $year = $request->input('year');
        config(["database.default" => $connection]);
        $sy_id = MyHelper::getSchoolYearID($year);

        try {
            $config = BasicSchoolConfig::where('sy_id', '=', $sy_id)->first();
            if (is_null($config)) {
                return response()->json([
                    'status' => false,
                    'message' => 'No school configuration found for year: ' . $year . '. Please save the school\'s basic information first.',
                ], 404);
            }
            $config->val1 = $request->input('computationMethod');
            $config->val2 = $request->input('affichagePromotion');
            $config->update();
            return response()->json([
                'status' => true,
                'message' => 'Annual report card parameters saved successfully.',
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to save annual report card parameters: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function upload(Request $request)
    {
        $request->validate([
            'connection' => 'required',
            'year' => 'required',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $connection = $request->input("connection");
        $year = $request->input("year");
        $connection = $request->input('connection');
        config(["database.default" => $connection]);
        //$name = $request->input('name');

        try {
            $sy_id = MyHelper::getSchoolYearID($year);
            $conf = BasicSchoolConfig::where('sy_id', "=", "$sy_id")->first();
            //$image = $request->file("image");
            //$imageName = "logo ".time() . '.' . $request->image->extension(); 
            //$imageName = "logo1.". $request->image->extension();
            $imageName = "logo1.png";
            $request->image->move(public_path("images/$connection/logo"), $imageName);
            //$product->image_path = "images/$connection/" . $imageName;         
            //echo "1"; //Product saved
            return response()->json([
                'status' => true,
                'message' => 'Logo uploaded successfully',
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to upload logo: ' . $e->getMessage(),
            ], 500);
        }
    }
}
