# AI INTERVIEW — Intelligent Interview Preparation and Performance Analysis System
> **“Practice Smarter. Interview Better.”**  
> *MCA Major Project & Academic Viva Reference Implementation*

---

## 1. Executive Summary & Problem Statement

### Problem Statement
Traditional technical interview preparation is largely static and passive. Candidates memorize static question lists (e.g., LeetCode, tutorial blogs) without real-time conversational evaluation, contextual follow-ups, or objective grading across communication and technical depth. Candidates lack feedback on *why* an answer is weak, and how difficulty should adapt based on their individual aptitude.

### Proposed System
**AI INTERVIEW** is an intelligent, database-driven, multi-page web platform that provides:
1. **Dynamic, Adaptive Mock Interviews**: Difficulty scales in real-time (Beginner $\rightarrow$ Intermediate $\rightarrow$ Advanced) based on evaluated performance.
2. **7-Dimension AI Answer Evaluation**: Evaluates answers across Relevance, Correctness, Completeness, Technical Depth, Clarity, Confidence, and Communication.
3. **Automated Weakness Detection**: Tracks performance at the topic level to isolate conceptual gaps (e.g., SQL JOINs, Python Garbage Collection, Java Memory Model).
4. **AI Coach & 7-Day Personalized Roadmaps**: Formulates tailored daily study plans based on actual weaknesses.
5. **Deterministic Career Readiness Score**: Combines technical performance, communication, consistency, and skill coverage into an objective hiring-readiness index.
6. **High-Reliability Fallback Engine**: Continues operating with complete evaluation capabilities even without internet or when API quotas expire.

---

## 2. Technology Stack

- **Frontend**: HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, Vanilla JavaScript (ES6+), Chart.js 4.4.
- **Backend**: PHP 8.1+ (Object-Oriented, strict PDO database layer, no mixed MySQLi).
- **Database**: MySQL 8.0+ / MariaDB 10.4+ (InnoDB Storage Engine, strict Foreign Keys, UTF8mb4 Unicode).
- **Web Server**: Apache (XAMPP).
- **Artificial Intelligence**: Google Gemini REST API (`gemini-1.5-flash`) via server-side PHP cURL with deterministic local rubric fallback.

---

## 3. System Architecture

```text
       [ Candidate / Admin Browser ]
                    │
            HTTPS / CSRF Token
                    ▼
          [ Apache Web Server ]
                    │
         [ PHP 8+ MVC Architecture ]
                    │
       ┌────────────┴────────────┐
       ▼                         ▼
 [ PDO Database Layer ]   [ AIService.php ]
       │                         │
       ▼                         ├──► [ Google Gemini REST API ]
[ MySQL 8+ InnoDB ]              │      (Primary Evaluation)
 (ai_interview_platform)         └──► [ Fallback Rubric Engine ]
                                        (Deterministic Local Fallback)
```

---

## 4. Database Architecture (19 Normalized InnoDB Tables)

All queries across the application strictly conform to this schema:

1. `roles`: Access permissions (`admin` [ID: 1], `candidate` [ID: 2]).
2. `users`: Core authentication record (`full_name`, `email`, `password_hash`, `experience_level`, `career_goal`, `account_status`).
3. `user_profiles`: Extended profile (`avatar_url`, `bio`, `phone`, `github_url`, `linkedin_url`, `skills_summary`).
4. `user_stats`: Aggregated summary (`total_interviews`, `completed_interviews`, `average_score`, `best_score`, `current_streak`, `career_readiness_score`).
5. `skills`: Master competency catalog (`Python`, `SQL`, `DBMS`, `Java`, `Web Development`, `Data Science`, `Machine Learning`, `HR & Behavioral`, etc.).
6. `questions`: Curated question repository with difficulties, topics, benchmark answers, and rubrics.
7. `interviews`: Master interview session records (`target_difficulty`, `current_difficulty_level`, `status`, `final_score`, `uuid`).
8. `interview_questions`: Ordered question slots assigned to an interview session.
9. `answers`: Submitted answers, character counts, and response times.
10. `evaluations`: 7-dimension scoring breakdown, strengths, weaknesses, feedback, and suggested improvements.
11. `user_skill_scores`: Running topic and skill proficiency ledger (detects `weak`, `moderate`, and `strong` competencies).
12. `recommendations`: Actionable practice suggestions linked to detected weak skills.
13. `improvement_plans`: 7-day structured study plans generated upon session completion.
14. `notifications`: In-app notification feed (welcomes, score releases, alerts, announcements).
15. `password_resets`: SHA-256 hashed reset tokens with strict 1-hour expiration.
16. `login_attempts`: Rate-limiting table tracking IP and email attempts to thwart brute-force attacks.
17. `activity_logs`: Administrative and candidate security audit trail.
18. `achievements`: Gamification badge catalog (First Milestone, 5-Day Streak, High Performer, etc.).
19. `user_achievements`: Relational bridge mapping unlocked badges to candidates.

---

## 5. Adaptive Interview Algorithm (For Academic Viva)

The adaptive difficulty algorithm is deterministic and operates after each answer evaluation:

$$\text{Difficulty Level} \in \{1: \text{Beginner}, 2: \text{Intermediate}, 3: \text{Advanced}\}$$

- **Score $\ge 80\%$**:
  $$\text{Next Level} = \min(3, \text{Current Level} + 1)$$
  *Rationale*: Candidate demonstrates high mastery; escalate to complex architectural, internal, or optimization questions.
- **Score between $60\%$ and $79\%$**:
  $$\text{Next Level} = \text{Current Level}$$
  *Rationale*: Candidate exhibits satisfactory comprehension; maintain level to test horizontal domain breadth.
- **Score $< 60\%$**:
  $$\text{Next Level} = \max(1, \text{Current Level} - 1)$$
  *Rationale*: Candidate has conceptual gaps; reduce complexity or ask a reinforcing question on the same topic.
- **Topic Persistence**: When a topic repeatedly scores $< 60\%$, the system flags it as a `weak` area in `user_skill_scores` and prioritizes that topic in subsequent question generation.

---

## 6. Deterministic Career Readiness Score Formula

Rather than generating random percentages, the **Career Readiness Score** ($0.0 \text{ to } 100.0\%$) is computed mathematically:

$$\text{Readiness Score} = (\bar{S}_{\text{tech}} \times 0.40) + (\bar{S}_{\text{comm}} \times 0.25) + C_{\text{consistency}} + B_{\text{coverage}}$$

Where:
- $\bar{S}_{\text{tech}}$: Average Technical Knowledge score across all submitted answers ($40\%$ weight).
- $\bar{S}_{\text{comm}}$: Average Clarity and Communication score across all answers ($25\%$ weight).
- $C_{\text{consistency}}$: Practice consistency factor ($20\%$ weight, $\min(20, \text{Completed Interviews} \times 4.0)$).
- $B_{\text{coverage}}$: Skill breadth factor ($15\%$ weight, $\min(15, \text{Distinct Skills Attempted} \times 3.0)$).

---

## 7. Installation & Setup on XAMPP

### Step 1: Extract Files
1. Copy or extract the `AI-Interview-Platform` folder into your XAMPP web root:
   ```text
   C:\xampp\htdocs\AI-Interview-Platform\
   ```

### Step 2: Start XAMPP Services
1. Open **XAMPP Control Panel**.
2. Click **Start** for **Apache**.
3. Click **Start** for **MySQL**.

### Step 3: Import Database
1. Open your browser and navigate to:
   ```text
   http://localhost/phpmyadmin/
   ```
2. Click on the **Import** tab at the top.
3. Click **Choose File** and browse to:
   ```text
   C:\xampp\htdocs\AI-Interview-Platform\database\ai_interview_platform.sql
   ```
4. Click **Import** (or **Go**).
5. Ensure 19 tables and seed data are imported with green checkmarks.

### Step 4: Configure Environment (Optional)
The system runs out-of-the-box using standard XAMPP defaults (`localhost`, user: `root`, no password).
If you have a Google Gemini API key:
1. Open `config/config.php` or create a `.env` file from `.env.example`.
2. Add your key:
   ```php
   define('GEMINI_API_KEY', 'AIzaSy...');
   ```
*(Note: If no API key is provided, the built-in deterministic local evaluation engine automatically runs seamlessly without errors).*

### Step 5: Access Application
Open your browser and visit:
```text
http://localhost/AI-Interview-Platform/
```

---

## 8. Default Credentials for Viva Demonstration

### Administrator Account
- **Email**: `admin@aiinterview.com`
- **Password**: `Admin@12345`
- **Access Level**: Full Administrative Access (`admin/index.php`)

### Registering Candidate Accounts
- Navigate to `register.php` and create any test candidate account (e.g. `jane@example.com`, password: `Password@123`).

---

## 9. Academic Viva Presentation Q&A Reference

**Q1: How does your system ensure security against SQL Injection and XSS?**  
*Answer*: All database queries use PDO prepared statements with parameterized inputs (`:param`), completely separating query structure from user data. Output rendering uses the `e()` helper function wrapping `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. All state-mutating requests enforce cryptographically secure CSRF tokens.

**Q2: What happens if the Gemini AI API goes down or the internet is disconnected?**  
*Answer*: The system features a built-in fallback evaluation engine in `includes/AIService.php`. It matches keywords against pre-seeded rubric benchmarks in the database, analyzes response structure, completeness, and clarity, and returns deterministic 7-dimension scores with `evaluation_source = 'fallback_engine'`. The user experience remains uninterrupted.

**Q3: How are passwords stored?**  
*Answer*: Passwords are never stored in plaintext. They are hashed using PHP’s `password_hash($password, PASSWORD_BCRYPT)` with standard work factors, and authenticated using constant-time `password_verify()`.

**Q4: How does the weakness detection feature work?**  
*Answer*: After every answer evaluation, the score is mapped to the question’s topic in `user_skill_scores`. The system maintains a running moving average. When a topic’s average falls below $60\%$, its status is updated to `weak`, automatically generating high-priority entries in `recommendations` and seeding the 7-Day Improvement Plan.
