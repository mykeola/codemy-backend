This document outlines every module, endpoint, and data requirement in your **Modular Monolith** to ensure the team can scale the platform without breaking your "Triple-Lock" payout logic or modular boundaries.

---

## **1. Global API Standards**

* **Base URL:** `http://localhost:8000/api`
* **Authentication:** Bearer Token via `Laravel Sanctum`.
* **Response Envelope:**
```json
{
  "status": "success | error",
  "message": "Human readable summary",
  "data": { ... }
}

```


* **File Uploads:** Use `multipart/form-data`. For `PUT` requests with files, use `POST` and include a `_method: PUT` field.

---

## **2. Module: Auth**

*Manages Students, Lecturers, and Admins.*

| Method | Endpoint | Auth | Request Body | Description |
| --- | --- | --- | --- | --- |
| `POST` | `/auth/student/register` | None | `name`, `email`, `password` | Registers a new student. |
| `POST` | `/auth/student/login` | None | `email`, `password` | Logs in student; returns token. |
| `POST` | `/auth/lecturer/login` | None | `email`, `password` | Logs in lecturer. |
| `POST` | `/admin/login` | None | `email`, `password` | Logs in admin. |
| `GET` | `/auth/student/me` | Student | None | Returns authenticated user profile. |
| `POST` | `/logout` | Any | None | Revokes the current access token. |

---

## **3. Module: Course**

*The core content engine. Uses soft deletes.*

| Method | Endpoint | Auth | Request Body | Description |
| --- | --- | --- | --- | --- |
| `GET` | `/courses` | None | None | Lists all published courses. |
| `GET` | `/courses/{id}` | Optional | None | Course details; enforces 3-tier access. |
| `POST` | `/courses` | Admin/Lec | `FormData` (title, price, thumbnail) | Creates a new course. |
| `PUT` | `/courses/{id}` | Owner/Admin | `FormData` | Updates course details or status. |
| `DELETE` | `/courses/{id}` | Owner/Admin | `reason` (optional) | Soft deletes a course. |
| `GET` | `/courses/mine` | Lecturer | None | Lists all courses owned by lecturer. |

---

## **4. Module: Subscription & Payment**

*The "Triple-Lock" system logic.*

| Method | Endpoint | Auth | Request Body | Description |
| --- | --- | --- | --- | --- |
| `POST` | `/subscription/subscribe` | Student | None | Starts ₦4,990 Paystack checkout. |
| `POST` | `/subscription/courses/{id}/buy` | Student | None | Initializes direct course purchase. |
| `GET` | `/payment/callback` | None | `reference` | Verifies status and fires `PaymentProcessed`. |
| `POST` | `/payment/webhook` | None | `x-paystack-signature` | Background verification from Paystack. |
| `POST` | `/student/courses/{course}/certificate-retry` | Student | None | Initializes ₦1,000 payment after 3 downloads of the same course.|

**Constraints:**

1. **GrantSubscriptionListener:** On success, randomly allocates 100 courses where `price` is 0 or null.
2. **Logic Guard:** Skips any course that is already permanently purchased or has an active 30-day enrollment.

---

## **5. Module: Earning**

*Revenue splitting and ledger.*

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `GET` | `/lecturer/earnings` | Lecturer | Returns balance, lifetime total, and history. |
| `GET` | `/lecturer/stats` | Lecturer | Returns students count, revenue, and ratings. |

**Rules:**

* **Direct Sale:** 80% to Lecturer.
* **Retainer:** Paid to Lecturer upon subscription course allocation.
* **Engagement Bonus:** Paid when a subscriber first enrolls in a pool course.

---

## **6. Module: Marketplace**

*Digital products (Ebooks, Materials).*

| Method | Endpoint | Auth | Request Body | Description |
| --- | --- | --- | --- | --- |
| `GET` | `/marketplace/products` | None | None | Lists active digital products. |
| `POST` | `/marketplace/lecturer/products` | Lecturer | `FormData` (digital_file, thumb) | Uploads private file to `local` disk. |
| `POST` | `/marketplace/checkout` | Student | `product_ids` (array) | Group purchase checkout. |
| `GET` | `/marketplace/generate-link/{id}` | Student | None | Generates a 15-min signed download URL. |

---

## **7. Module: Student Progress & Quiz**

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `POST` | `/student/lessons/{id}/complete` | Student | Marks lesson as done; updates progress bar. |
| `GET` | `/quiz/{id}/start` | Student | Fetches questions; hides `correct_answer`. |
| `POST` | `/quiz/{id}/submit` | Student | Grades quiz; updates `quiz_attempts` table. |
| `GET` | `/student/courses/{id}/certificate` | Student | Downloads PDF if progress >= 70%. |

---

### **Handover Instruction for Antigravity**

> **Internal Rule:** "Never bypass the Service layer."
> If a feature requires checking if a user can access a course, the developer **must** call `CourseAccessService@canAccess` instead of writing a manual query in the Controller. This ensures the 30-day window and purchase logic remain consistent across the entire platform.
