<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use LogicException;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || ! config('college.demo')) {
            throw new LogicException('Sample courses may only be seeded in demo, non-production environments.');
        }
        $courses = json_decode(<<<'JSON'
[
  {
    "title": "Office & Computer Packages",
    "subject": "Computer Packages",
    "duration_weeks": 6,
    "fee_kes": 6500,
    "summary": "Build confidence with the everyday tools of work.",
    "description": "Learn to create documents, organize spreadsheets, prepare presentations and work confidently online.",
    "curriculum": [
      {
        "title": "Computer essentials",
        "description": "Files, folders, email and staying safe online."
      },
      {
        "title": "Documents that work",
        "description": "Write, format and share professional documents."
      },
      {
        "title": "Spreadsheets made practical",
        "description": "Formulas, tables and useful everyday calculations."
      },
      {
        "title": "Present your ideas",
        "description": "Build a clear presentation and a final practical project."
      }
    ],
    "slug": "office-computer-packages",
    "is_published": true
  },
  {
    "title": "Cybersecurity Fundamentals",
    "subject": "Cybersecurity",
    "duration_weeks": 8,
    "fee_kes": 12000,
    "summary": "Learn to defend real systems.",
    "description": "Explore network security, ethical hacking basics and incident response through practical exercises in authorized lab environments.",
    "curriculum": [
      {
        "title": "Security fundamentals",
        "description": "Core concepts, common threats and how attacks happen."
      },
      {
        "title": "Network security basics",
        "description": "Firewalls, VPNs and securing a small business network."
      },
      {
        "title": "Ethical hacking introduction",
        "description": "Authorized scanning, vulnerability assessment and hands-on labs."
      },
      {
        "title": "Incident response",
        "description": "Practice what to do when something goes wrong."
      }
    ],
    "slug": "cybersecurity-fundamentals",
    "is_published": true
  },
  {
    "title": "Digital Marketing Essentials",
    "subject": "Digital Marketing",
    "duration_weeks": 4,
    "fee_kes": 8000,
    "summary": "Turn your ideas into campaigns that connect.",
    "description": "Discover how to plan content, reach an audience and understand what your marketing results mean.",
    "curriculum": [
      {
        "title": "Know your audience",
        "description": "Build a practical audience and channel plan."
      },
      {
        "title": "Content and social media",
        "description": "Create a consistent, useful content calendar."
      },
      {
        "title": "Search and campaigns",
        "description": "Explore search basics and campaign planning."
      },
      {
        "title": "Measure and improve",
        "description": "Read campaign results and decide what to change."
      }
    ],
    "slug": "digital-marketing-essentials",
    "is_published": true
  },
  {
    "title": "Digital Graphics & Art",
    "subject": "Graphics & Design",
    "duration_weeks": 6,
    "fee_kes": 9000,
    "summary": "Make your ideas visible.",
    "description": "Explore visual communication, layout and digital design through a series of practical creative projects.",
    "curriculum": [
      {
        "title": "Design foundations",
        "description": "Work with color, type and visual hierarchy."
      },
      {
        "title": "Digital tools",
        "description": "Get comfortable with a practical design workflow."
      },
      {
        "title": "Brand and layout",
        "description": "Create consistent assets for print and screens."
      },
      {
        "title": "Portfolio project",
        "description": "Develop, refine and present your own design project."
      }
    ],
    "slug": "digital-graphics-art",
    "is_published": true
  },
  {
    "title": "Web Development Bootcamp",
    "subject": "Web Development",
    "duration_weeks": 12,
    "fee_kes": 25000,
    "summary": "Build a website from your first line of code.",
    "description": "Move from HTML and CSS to interactive web pages, backend fundamentals and a project you can demonstrate.",
    "curriculum": [
      {
        "title": "Structure and style",
        "description": "Build accessible pages with HTML and CSS."
      },
      {
        "title": "Interaction",
        "description": "Add behavior with JavaScript and browser tools."
      },
      {
        "title": "Backend foundations",
        "description": "Explore PHP, databases and handling forms."
      },
      {
        "title": "Build and launch",
        "description": "Test and deploy a complete website project."
      }
    ],
    "slug": "web-development-bootcamp",
    "is_published": true
  },
  {
    "title": "Software Development Fundamentals",
    "subject": "Software Development",
    "duration_weeks": 12,
    "fee_kes": 25000,
    "summary": "Learn to think, build and solve with code.",
    "description": "Develop programming habits through practical problems, version control and a complete application project.",
    "curriculum": [
      {
        "title": "Programming foundations",
        "description": "Variables, conditions, loops and functions."
      },
      {
        "title": "Data and structure",
        "description": "Model a problem and organize your code."
      },
      {
        "title": "Tools and testing",
        "description": "Practice Git, debugging and automated tests."
      },
      {
        "title": "Application project",
        "description": "Build a small application and explain your decisions."
      }
    ],
    "slug": "software-development-fundamentals",
    "is_published": true
  },
  {
    "title": "Practical AI Tools for Work",
    "subject": "AI & Automation",
    "duration_weeks": 4,
    "fee_kes": 7500,
    "summary": "Put useful AI skills into your everyday work.",
    "description": "Explore responsible use of AI for research, writing and repeatable workflows, with a focus on checking results.",
    "curriculum": [
      {
        "title": "AI foundations",
        "description": "Understand capabilities, limits and responsible use."
      },
      {
        "title": "Better prompts",
        "description": "Give clear instructions and evaluate responses."
      },
      {
        "title": "Everyday workflows",
        "description": "Explore drafting, research and organization."
      },
      {
        "title": "Practical automation",
        "description": "Design a useful workflow with human review."
      }
    ],
    "slug": "practical-ai-tools-for-work",
    "is_published": true
  }
]
JSON, true, 512, JSON_THROW_ON_ERROR);
        foreach ($courses as $course) {
            Course::firstOrCreate(['slug' => $course['slug']], $course);
        }
    }
}
