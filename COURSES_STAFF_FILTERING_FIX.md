# Courses Staff Filtering Fix

## Problem
The courses added by staff members were not showing up properly because the courses table was missing the `staff_id` column to properly associate courses with the staff members who created them.

## Root Cause
1. The `courses` table structure was missing the `staff_id` column
2. The code was trying to filter by `created_by` but this column might not exist in the actual database
3. The queries were not properly filtering courses by the staff member who created them

## Solution

### 1. Database Structure Fix
Run the following scripts in order:

1. **`staffs/academics/fix_courses_staff_id.php`** - Adds missing columns to the courses table:
   - `staff_id` - Links course to the staff member who created it
   - `created_by` - Alternative tracking column
   - `subject` - Subject of the course
   - `class_level` - Class level for the course
   - `status` - Course status (active/inactive/draft)

2. **`staffs/academics/update_existing_courses_staff_id.php`** - Updates existing courses:
   - Sets `staff_id` from `created_by` where available
   - Assigns unassigned courses to a fallback staff member
   - Provides summary of courses by staff

### 2. Code Changes

#### `save-course.php`
- Updated to properly set both `staff_id` and `created_by` when creating new courses
- Added fallback logic for different column availability scenarios

#### `courses.php`
- Updated the main query to filter by `staff_id` OR `created_by`
- Added fallback queries for different database states
- Updated statistics query to count courses properly by staff

### 3. Expected Database Schema After Fix

```sql
CREATE TABLE `courses` (
  `course_id` int(11) NOT NULL AUTO_INCREMENT,
  `course_name` varchar(255) NOT NULL,
  `course_code` varchar(50) NOT NULL,
  `curriculum_type_id` int(11) NOT NULL,
  `level` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `subject` varchar(100) NOT NULL,
  `class_level` varchar(100) NOT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `folder_id` int(11) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `status` enum('active','inactive','draft') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`course_id`),
  UNIQUE KEY `course_code` (`course_code`),
  KEY `idx_courses_staff_id` (`staff_id`),
  KEY `idx_courses_created_by` (`created_by`),
  KEY `idx_courses_subject` (`subject`),
  KEY `idx_courses_class_level` (`class_level`),
  KEY `idx_courses_status` (`status`)
);
```

## How to Apply the Fix

1. **Run the database fix script:**
   ```
   http://your-domain/staffs/academics/fix_courses_staff_id.php
   ```

2. **Update existing courses:**
   ```
   http://your-domain/staffs/academics/update_existing_courses_staff_id.php
   ```

3. **Test the functionality:**
   - Login as a staff member
   - Go to the courses page
   - Create a new course
   - Verify that only courses created by that staff member are visible

## Result
After applying this fix:
- Staff members will only see courses they created
- New courses will be properly associated with the creating staff member
- The system will work with both `staff_id` and `created_by` columns for maximum compatibility
- Existing courses will be properly assigned to staff members

## Verification
To verify the fix is working:
1. Check that the courses table has the new columns
2. Verify that new courses are created with proper staff_id
3. Confirm that staff members only see their own courses
4. Test that the course count statistics are accurate