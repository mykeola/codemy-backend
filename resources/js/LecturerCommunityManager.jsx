import { useState, useEffect } from 'react';
import { MessageCircle, Search, ChevronRight, Hash } from 'lucide-react';
import api from '../../api/axios';
import CourseForum from './CourseForum';

const LecturerCommunityManager = ({ currentUser }) => {
    const [courses, setCourses] = useState([]);
    const [selectedCourseId, setSelectedCourseId] = useState(null);
    const [loading, setLoading] = useState(true);

    // 1. Fetch Lecturer's Courses
    useEffect(() => {
        const fetchMyCourses = async () => {
            try {
                const res = await api.get('/courses/mine'); // Using the route we confirmed exists
                setCourses(res.data.data);

                // Auto-select first course if available
                if (res.data.data.length > 0) {
                    setSelectedCourseId(res.data.data[0].id);
                }
            } catch (error) {
                console.error("Failed to fetch lecturer courses", error);
            } finally {
                setLoading(false);
            }
        };

        fetchMyCourses();
    }, []);

    const selectedCourse = courses.find(c => c.id === selectedCourseId);

    if (loading) return <div className="p-10 text-center text-slate-500">Loading your communities...</div>;

    return (
        <div className="flex h-[85vh] bg-white rounded-2xl shadow-xl overflow-hidden border border-slate-200">
            {/* --- LEFT: COURSE LIST SIDEBAR --- */}
            <div className="w-80 bg-slate-50 border-r border-slate-200 flex flex-col">
                <div className="p-4 border-b border-slate-200 bg-white">
                    <h2 className="font-bold text-slate-800 flex items-center gap-2">
                        <MessageCircle size={20} className="text-primary" />
                        Communities
                    </h2>
                    <p className="text-xs text-slate-500 mt-1">Select a course to chat with students.</p>
                </div>

                <div className="flex-1 overflow-y-auto p-2 space-y-1">
                    {courses.map(course => (
                        <button
                            key={course.id}
                            onClick={() => setSelectedCourseId(course.id)}
                            className={`w-full text-left p-3 rounded-xl transition flex items-center justify-between group
                                ${selectedCourseId === course.id
                                    ? 'bg-white shadow-sm border border-slate-200 ring-1 ring-primary/20'
                                    : 'hover:bg-white hover:shadow-sm border border-transparent'
                                }
                            `}
                        >
                            <div className="flex items-center gap-3 overflow-hidden">
                                <div className={`p-2 rounded-lg ${selectedCourseId === course.id ? 'bg-primary/10 text-primary' : 'bg-slate-200 text-slate-500'}`}>
                                    <Hash size={16} />
                                </div>
                                <div className="overflow-hidden">
                                    <h3 className={`text-sm font-bold truncate ${selectedCourseId === course.id ? 'text-slate-800' : 'text-slate-600'}`}>
                                        {course.title}
                                    </h3>
                                    <p className="text-[10px] text-slate-400">
                                        {course.students_count || 0} students
                                    </p>
                                </div>
                            </div>
                            {selectedCourseId === course.id && <ChevronRight size={14} className="text-primary" />}
                        </button>
                    ))}

                    {courses.length === 0 && (
                        <div className="p-4 text-center text-slate-400 text-xs">
                            No courses found. Create a course first.
                        </div>
                    )}
                </div>
            </div>

            {/* --- RIGHT: CHAT AREA --- */}
            <div className="flex-1 flex flex-col bg-slate-100 relative">
                {selectedCourse ? (
                    <div className="flex-1 flex flex-col h-full p-4">
                        <div className="mb-4 flex items-center justify-between">
                            <div>
                                <h1 className="text-xl font-bold text-slate-800">{selectedCourse.title}</h1>
                                <p className="text-xs text-slate-500">Community Channel</p>
                            </div>
                            <div className="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-full text-xs font-bold">
                                Live
                            </div>
                        </div>

                        {/* REUSING YOUR EXISTING COMPONENT */}
                        <div className="flex-1 overflow-hidden rounded-xl shadow-sm border border-slate-200 bg-white">
                            <CourseForum
                                courseId={selectedCourseId}
                                currentUser={currentUser}
                            />
                        </div>
                    </div>
                ) : (
                    <div className="flex-1 flex flex-col items-center justify-center text-slate-400">
                        <MessageCircle size={48} className="mb-4 opacity-20" />
                        <p>Select a community to start chatting.</p>
                    </div>
                )}
            </div>
        </div>
    );
};

export default LecturerCommunityManager;
