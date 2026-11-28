
UPDATE roles SET display_name = 'مدیر ارشد سامانه', base_role = 'super_admin', home_route = '/admin/dashboard', is_system = 1, description = 'دسترسی کامل به مدیریت کلان مدارس، سیستم و تنظیمات' WHERE slug = 'super_admin';
UPDATE roles SET display_name = 'مدیر مدرسه', base_role = 'director', home_route = '/director/dashboard', is_system = 1, description = 'مدیریت کلی آموزشگاه، نظارت بر کادر، عملکرد و گزارشات' WHERE slug = 'director';
UPDATE roles SET display_name = 'معاون آموزشی', base_role = 'vice_principal', home_route = '/vice-principal/dashboard', is_system = 1, description = 'مدیریت اجرایی کلاس‌ها، دانش‌آموزان، ثبت‌نام و کادر آموزشی' WHERE slug = 'vice_principal';
UPDATE roles SET display_name = 'مشاور تحصیلی', base_role = 'counselor', home_route = '/counselor/dashboard', is_system = 1, description = 'برنامه‌ریزی مطالعاتی دانش‌آموزان، ثبت یادداشت و مشاوره‌های فردی' WHERE slug = 'counselor';
UPDATE roles SET display_name = 'دبیر / آموزگار', base_role = 'teacher', home_route = '/teacher/dashboard', is_system = 1, description = 'مدیریت کلاس درس، آزمون‌ها، تکالیف و حضور و غیاب کلاسی' WHERE slug = 'teacher';
UPDATE roles SET display_name = 'دانش‌آموز', base_role = 'student', home_route = '/student/dashboard', is_system = 1, description = 'شرکت در آزمون‌ها، ارسال تکالیف و مشاهده کارنامه تحصیلی' WHERE slug = 'student';
UPDATE roles SET display_name = 'ولی دانش‌آموز', base_role = 'parent', home_route = '/parent/dashboard', is_system = 1, description = 'مشاهده وضعیت فرزندان، حضور و غیاب، نمرات و ارتباط با مدرسه' WHERE slug = 'parent';
