from typing import List, Optional, Literal, Dict, Any
from pydantic import BaseModel, Field


class LessonPlanSection(BaseModel):
    title: str
    minutes: Optional[int] = None
    teacher_actions: List[str] = Field(default_factory=list)
    student_actions: List[str] = Field(default_factory=list)
    materials: List[str] = Field(default_factory=list)
    citations: List[int] = Field(default_factory=list, description="List of chunk refs like [1,2] meaning C1,C2")


class LessonPlanOutput(BaseModel):
    artifact_type: Literal["lesson_plan"] = "lesson_plan"
    topic: str
    grade_level: Optional[str] = None
    subject: Optional[str] = None

    learning_objectives: List[str] = Field(default_factory=list)
    key_terms: List[str] = Field(default_factory=list)
    prerequisites: List[str] = Field(default_factory=list)

    sections: List[LessonPlanSection] = Field(default_factory=list)

    differentiation: List[str] = Field(default_factory=list)
    assessment: List[str] = Field(default_factory=list)
    homework: List[str] = Field(default_factory=list)


class QuizQuestion(BaseModel):
    q_id: str = Field(..., description="e.g. q_1, q_2")
    type: Literal["mcq", "short_answer", "true_false"]
    difficulty: Optional[Literal["easy", "medium", "hard"]] = None
    prompt: str
    options: Optional[List[str]] = None
    answer: Any
    explanation: Optional[str] = None
    marks: int = 1
    citations: List[int] = Field(default_factory=list, description="List of chunk refs like [1,3] meaning C1,C3")


class QuizOutput(BaseModel):
    artifact_type: Literal["quiz"] = "quiz"
    topic: str
    grade_level: Optional[str] = None
    subject: Optional[str] = None
    total_marks: Optional[int] = None
    questions: List[QuizQuestion] = Field(default_factory=list)


class ExamQuestion(BaseModel):
    q_id: str = Field(..., description="e.g. A1, A2, B1 or q_1")
    type: Literal["mcq", "short_answer", "long_answer", "true_false", "problem"]
    prompt: str
    marks: int
    answer_guide: str
    citations: List[int] = Field(default_factory=list, description="List of chunk refs like [2,4] meaning C2,C4")


class ExamSection(BaseModel):
    section_id: str = Field(..., description="e.g. A, B, C")
    title: str
    instructions: Optional[str] = None
    questions: List[ExamQuestion] = Field(default_factory=list)


class ExamOutput(BaseModel):
    artifact_type: Literal["exam"] = "exam"
    topic: str
    grade_level: Optional[str] = None
    subject: Optional[str] = None
    duration_minutes: Optional[int] = None
    total_marks: Optional[int] = None
    sections: List[ExamSection] = Field(default_factory=list)